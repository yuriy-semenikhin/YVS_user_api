CREATE PROCEDURE procedure_add_new_service_request(
    IN `$service_name` VARCHAR(120),
    IN `$recovery_email` VARCHAR(254),
    IN new_password BLOB,
    IN `$allowed_networks` TEXT
)
BEGIN
    DECLARE new_salt BINARY(32);
    DECLARE new_digest BINARY(32);
    CALL procedure_derive_new_password(new_password, new_salt, new_digest);
    INSERT INTO services(name, email, password_salt, password_hash, networks)
    VALUES (`$service_name`, `$recovery_email`, new_salt, new_digest, `$allowed_networks`);
END$$

CREATE PROCEDURE procedure_verify_recovery_password(
    IN `$service_id` BIGINT,
    IN supplied_password BLOB
)
BEGIN
    SELECT email, generation FROM services
    WHERE id = `$service_id` AND state = 'active'
      AND password_hash = derive_password_digest(supplied_password, password_salt);
END$$

CREATE PROCEDURE procedure_save_service_recovery_code(
    IN `$service_id` BIGINT,
    IN `$expected_generation` BIGINT,
    IN `$recovery_code_hash` CHAR(64)
)
BEGIN
    UPDATE services SET recovery_code_hash=UNHEX(`$recovery_code_hash`),recovery_expires_at=UTC_TIMESTAMP(6)+INTERVAL 15 MINUTE
     WHERE id=`$service_id` AND state='active' AND generation=`$expected_generation`;
     SELECT ROW_COUNT() AS changed;
END$$

CREATE PROCEDURE procedure_redeem_service_recovery_code(
    IN `$service_id` BIGINT,
    IN `$recovery_code_hash` CHAR(64),
    IN `$new_token_hash` CHAR(64),
    IN `$encrypted_token` VARCHAR(192)
)
BEGIN
    UPDATE services SET current_token_hash=UNHEX(`$new_token_hash`),previous_token_hash=NULL,encrypted_service_token=`$encrypted_token`,
     token_issued_at=UTC_TIMESTAMP(6),generation=generation+1,recovery_code_hash=NULL,recovery_expires_at=NULL
     WHERE id=`$service_id` AND state='active' AND recovery_code_hash=UNHEX(`$recovery_code_hash`) AND recovery_expires_at>UTC_TIMESTAMP(6);
     SELECT ROW_COUNT() AS changed;
END$$

CREATE PROCEDURE procedure_get_service_token_access(
    IN `$service_id` BIGINT,
    IN `$presented_token_hash` CHAR(64)
)
BEGIN
    SELECT generation,networks,token_issued_at<=UTC_TIMESTAMP(6)-INTERVAL 3 HOUR AS due,
     IF(previous_token_hash=UNHEX(`$presented_token_hash`),encrypted_service_token,NULL) AS replacement
     FROM services WHERE id=`$service_id` AND state='active' AND
     (current_token_hash=UNHEX(`$presented_token_hash`) OR
     (previous_token_hash=UNHEX(`$presented_token_hash`) AND token_issued_at>UTC_TIMESTAMP(6)-INTERVAL 10 SECOND));
END$$

CREATE PROCEDURE procedure_rotate_service_token(
    IN `$service_id` BIGINT,
    IN `$expected_generation` BIGINT,
    IN `$presented_token_hash` CHAR(64),
    IN `$new_token_hash` CHAR(64),
    IN `$encrypted_token` VARCHAR(192)
)
BEGIN
    UPDATE services SET previous_token_hash=current_token_hash,current_token_hash=UNHEX(`$new_token_hash`),encrypted_service_token=`$encrypted_token`,
     token_issued_at=UTC_TIMESTAMP(6),generation=generation+1
     WHERE id=`$service_id` AND state='active' AND generation=`$expected_generation` AND current_token_hash=UNHEX(`$presented_token_hash`)
     AND token_issued_at<=UTC_TIMESTAMP(6)-INTERVAL 3 HOUR;
     SELECT ROW_COUNT() AS changed;
END$$

CREATE PROCEDURE procedure_add_new_user(
    IN `$service_id` BIGINT,
    IN `$user_id` CHAR(32),
    IN new_password BLOB
)
BEGIN
    DECLARE new_salt BINARY(32);
    DECLARE new_digest BINARY(32);
    CALL procedure_derive_new_password(new_password, new_salt, new_digest);
    INSERT INTO users(service_id, id, password_salt, password_hash, password_set_at)
    VALUES (`$service_id`, `$user_id`, new_salt, new_digest, UTC_TIMESTAMP());
     SELECT JSON_OBJECT('status','ok','user_id',`$user_id`) AS payload;
END$$

CREATE PROCEDURE procedure_delete_expired_user_sessions_if_due(
    IN `$service_id` BIGINT UNSIGNED,
    IN `$user_id` CHAR(32)
)
BEGIN
    IF EXISTS (
        SELECT 1 FROM users
        WHERE service_id = `$service_id` AND id = `$user_id`
          AND (last_session_cleanup_at IS NULL OR last_session_cleanup_at <= UTC_TIMESTAMP() - INTERVAL 24 HOUR)
    ) THEN
        DELETE FROM sessions
        WHERE service_id = `$service_id` AND user_id = `$user_id`
          AND session_expires_at(last_activity_at) <= UTC_TIMESTAMP(6);
        UPDATE users SET last_session_cleanup_at = UTC_TIMESTAMP()
        WHERE service_id = `$service_id` AND id = `$user_id`;
    END IF;
END$$

CREATE PROCEDURE procedure_verify_user_password(
    IN `$service_id` BIGINT UNSIGNED,
    IN `$user_id` CHAR(32),
    IN supplied_password BLOB
)
BEGIN
    SELECT password_change_due(password_set_at, UTC_TIMESTAMP()) AS password_change_suggested
    FROM users WHERE service_id = `$service_id` AND id = `$user_id`
      AND password_hash = derive_password_digest(supplied_password, password_salt);
END$$

CREATE PROCEDURE procedure_count_active_user_sessions(
    IN `$service_id` BIGINT UNSIGNED,
    IN `$user_id` CHAR(32)
)
BEGIN
    SELECT JSON_OBJECT('status','ok','active_sessions',(
        SELECT COUNT(*) FROM sessions
        WHERE service_id = `$service_id` AND user_id = `$user_id`
          AND session_expires_at(last_activity_at) > UTC_TIMESTAMP(6)
    )) AS payload
    FROM users WHERE service_id = `$service_id` AND id = `$user_id`;
END$$

CREATE PROCEDURE procedure_add_new_user_session(
    IN `$service_id` BIGINT UNSIGNED,
    IN `$user_id` CHAR(32),
    IN `$session_hash` CHAR(64)
)
BEGIN
    DECLARE login_time DATETIME(6) DEFAULT UTC_TIMESTAMP(6);
    INSERT INTO sessions(service_id,user_id,session_hash,last_activity_at)
    VALUES (`$service_id`,`$user_id`,UNHEX(`$session_hash`),login_time);
    SELECT DATE_FORMAT(session_expires_at(login_time),'%Y-%m-%dT%H:%i:%sZ') AS expires_at;
END$$

CREATE PROCEDURE procedure_refresh_active_user_session(
    IN `$service_id` BIGINT UNSIGNED,
    IN `$user_id` CHAR(32),
    IN `$session_hash` CHAR(64)
)
BEGIN
    DECLARE check_time DATETIME(6) DEFAULT UTC_TIMESTAMP(6);
    UPDATE sessions SET last_activity_at = GREATEST(last_activity_at,check_time)
    WHERE session_hash = UNHEX(`$session_hash`) AND service_id = `$service_id` AND user_id = `$user_id`
      AND session_expires_at(last_activity_at) > check_time;
    SELECT DATE_FORMAT(session_expires_at(sessions.last_activity_at),'%Y-%m-%dT%H:%i:%sZ') AS expires_at,
           password_change_due(users.password_set_at, UTC_TIMESTAMP()) AS password_change_suggested
    FROM sessions JOIN users ON users.service_id = sessions.service_id AND users.id = sessions.user_id
    WHERE sessions.session_hash = UNHEX(`$session_hash`)
      AND sessions.service_id = `$service_id` AND sessions.user_id = `$user_id`
      AND session_expires_at(sessions.last_activity_at) > check_time;
END$$
