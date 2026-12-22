CREATE PROCEDURE procedure_add_new_service_request(
    IN var_service_name VARCHAR(120),
    IN var_recovery_email VARCHAR(254),
    IN var_password BLOB,
    IN var_allowed_networks TEXT
)
BEGIN
    -- Insert a pending name/email pair with a salted password and networks. Duplicate pairs raise 1062.
    DECLARE var_password_salt BINARY(32);
    DECLARE var_password_hash BINARY(32);
    CALL procedure_derive_new_password(var_password, var_password_salt, var_password_hash);
    INSERT INTO services(service_name, recovery_email, password_salt, password_hash, allowed_networks)
    VALUES (var_service_name, var_recovery_email, var_password_salt, var_password_hash, var_allowed_networks);
END$$

CREATE PROCEDURE procedure_verify_recovery_password(
    IN var_service_id BIGINT UNSIGNED,
    IN var_password BLOB
)
BEGIN
    -- Return contact and generation for matching active service credentials, otherwise no row. Read only.
    SELECT recovery_email, generation FROM services
    WHERE service_id = var_service_id AND service_state = 'active'
      AND password_hash = derive_password_digest(var_password, password_salt);
END$$

CREATE PROCEDURE procedure_save_service_recovery_code(
    IN var_service_id BIGINT UNSIGNED,
    IN var_expected_generation BIGINT UNSIGNED,
    IN var_recovery_code_hash CHAR(64)
)
BEGIN
    -- Save the code digest for the verified service generation. Return change count and UTC deadline for email.
    DECLARE var_expiry DATETIME(6) DEFAULT UTC_TIMESTAMP(6) + INTERVAL required_setting('recovery_link_lifetime_minutes') MINUTE;
    UPDATE services
    SET recovery_code_hash = UNHEX(var_recovery_code_hash),
        recovery_expires_at = var_expiry
    WHERE service_id = var_service_id AND service_state = 'active'
      AND generation = var_expected_generation;
    SELECT ROW_COUNT() AS changed, DATE_FORMAT(var_expiry, '%Y-%m-%d %H:%i:%s UTC') AS recovery_expires_at;
END$$

CREATE PROCEDURE procedure_redeem_service_recovery_code(
    IN var_service_id BIGINT UNSIGNED,
    IN var_recovery_code_hash CHAR(64),
    IN var_new_token_hash CHAR(64),
    IN var_encrypted_service_token VARCHAR(192)
)
BEGIN
    -- For a matching live service code, replace both tokens and consume the code. Zero changes means denial.
    -- Consuming the code and issuing the replacement must succeed together.
    UPDATE services
    SET current_token_hash = UNHEX(var_new_token_hash),
        previous_token_hash = NULL, previous_token_expires_at = NULL,
        encrypted_service_token = var_encrypted_service_token,
        token_issued_at = UTC_TIMESTAMP(6),
        generation = generation + 1,
        recovery_code_hash = NULL,
        recovery_expires_at = NULL
    WHERE service_id = var_service_id AND service_state = 'active'
      AND recovery_code_hash = UNHEX(var_recovery_code_hash)
      AND recovery_expires_at > UTC_TIMESTAMP(6);
    SELECT ROW_COUNT() AS changed;
END$$

CREATE PROCEDURE procedure_get_service_token_access(
    IN var_service_id BIGINT UNSIGNED,
    IN var_presented_token_hash CHAR(64)
)
BEGIN
    -- Read access for an active service and token digest. Only an overlapping token receives the sealed replacement.
    SELECT generation, allowed_networks,
           token_issued_at <= UTC_TIMESTAMP(6) - INTERVAL token_rotation_interval_seconds() SECOND AS rotation_due,
           IF(previous_token_hash = UNHEX(var_presented_token_hash), encrypted_service_token, NULL)
               AS encrypted_service_token
    FROM services
    WHERE service_id = var_service_id AND service_state = 'active'
      AND (current_token_hash = UNHEX(var_presented_token_hash)
           OR (previous_token_hash = UNHEX(var_presented_token_hash)
               AND previous_token_expires_at > UTC_TIMESTAMP(6)));
END$$

CREATE PROCEDURE procedure_rotate_service_token(
    IN var_service_id BIGINT UNSIGNED,
    IN var_expected_generation BIGINT UNSIGNED,
    IN var_presented_token_hash CHAR(64),
    IN var_new_token_hash CHAR(64),
    IN var_encrypted_service_token VARCHAR(192)
)
BEGIN
    -- Swap the current digest and ciphertext only for the expected due generation. Return whether this caller won.
    UPDATE services
    SET previous_token_hash = current_token_hash,
        previous_token_expires_at = UTC_TIMESTAMP(6) + INTERVAL required_setting('token_overlap_seconds') SECOND,
        current_token_hash = UNHEX(var_new_token_hash),
        encrypted_service_token = var_encrypted_service_token,
        token_issued_at = UTC_TIMESTAMP(6),
        generation = generation + 1
    WHERE service_id = var_service_id AND service_state = 'active'
      AND generation = var_expected_generation
      AND current_token_hash = UNHEX(var_presented_token_hash)
      AND token_issued_at <= UTC_TIMESTAMP(6) - INTERVAL token_rotation_interval_seconds() SECOND;
    SELECT ROW_COUNT() AS changed;
END$$

CREATE PROCEDURE procedure_add_new_user(
    IN var_service_id BIGINT UNSIGNED,
    IN var_user_id CHAR(32),
    IN var_password BLOB
)
BEGIN
    -- Store a salted password under the service and user IDs and return registration JSON. Duplicate IDs fail.
    DECLARE var_password_salt BINARY(32);
    DECLARE var_password_hash BINARY(32);
    CALL procedure_derive_new_password(var_password, var_password_salt, var_password_hash);
    INSERT INTO users(service_id, user_id, password_salt, password_hash, password_set_at)
    VALUES (var_service_id, var_user_id, var_password_salt, var_password_hash, UTC_TIMESTAMP());
    SELECT JSON_OBJECT('status','ok','user_id',var_user_id) AS payload;
END$$

CREATE PROCEDURE procedure_delete_expired_user_sessions_if_due(
    IN var_service_id BIGINT UNSIGNED,
    IN var_user_id CHAR(32)
)
BEGIN
    -- For this service and user, delete expired sessions and stamp cleanup when due. No result rows.
    DECLARE var_interval INT UNSIGNED DEFAULT required_setting('session_cleanup_interval_hours');
    IF EXISTS (
        SELECT 1 FROM users
        WHERE service_id = var_service_id AND user_id = var_user_id
          AND (last_session_cleanup_at IS NULL OR last_session_cleanup_at <= UTC_TIMESTAMP() - INTERVAL var_interval HOUR)
    ) THEN
        DELETE FROM sessions
        WHERE service_id = var_service_id AND user_id = var_user_id
          AND expires_at <= UTC_TIMESTAMP(6);
        UPDATE users SET last_session_cleanup_at = UTC_TIMESTAMP()
        WHERE service_id = var_service_id AND user_id = var_user_id;
    END IF;
END$$

CREATE PROCEDURE procedure_verify_user_password(
    IN var_service_id BIGINT UNSIGNED,
    IN var_user_id CHAR(32),
    IN var_password BLOB
)
BEGIN
    -- Read password advice for matching service, user and password. Invalid credentials return no row.
    SELECT password_change_due(password_set_at, UTC_TIMESTAMP()) AS password_change_suggested
    FROM users WHERE service_id = var_service_id AND user_id = var_user_id
      AND password_hash = derive_password_digest(var_password, password_salt);
END$$

CREATE PROCEDURE procedure_count_active_user_sessions(
    IN var_service_id BIGINT UNSIGNED,
    IN var_user_id CHAR(32)
)
BEGIN
    -- Return the scoped live count as JSON or no row for an unknown user. Never refresh or clean up.
    SELECT JSON_OBJECT('status','ok','active_sessions',(
        SELECT COUNT(*) FROM sessions
        WHERE service_id = var_service_id AND user_id = var_user_id
          AND expires_at > UTC_TIMESTAMP(6)
    )) AS payload
    FROM users WHERE service_id = var_service_id AND user_id = var_user_id;
END$$

CREATE PROCEDURE procedure_add_new_user_session(
    IN var_service_id BIGINT UNSIGNED,
    IN var_user_id CHAR(32),
    IN var_session_hash CHAR(64)
)
BEGIN
    -- Store the scoped session digest and deadline and return its UTC expiry. Duplicate digests fail.
    DECLARE var_login_time DATETIME(6) DEFAULT UTC_TIMESTAMP(6);
    DECLARE var_expiry DATETIME(6) DEFAULT session_expires_at(var_login_time);
    INSERT INTO sessions(service_id,user_id,session_hash,last_activity_at,expires_at)
    VALUES (var_service_id,var_user_id,UNHEX(var_session_hash),var_login_time,var_expiry);
    SELECT DATE_FORMAT(var_expiry,'%Y-%m-%dT%H:%i:%sZ') AS expires_at;
END$$

CREATE PROCEDURE procedure_refresh_active_user_session(
    IN var_service_id BIGINT UNSIGNED,
    IN var_user_id CHAR(32),
    IN var_session_hash CHAR(64)
)
BEGIN
    -- Refresh only a live scoped digest. Return expiry and advice or no row if the session cannot renew.
    DECLARE var_check_time DATETIME(6) DEFAULT UTC_TIMESTAMP(6);
    UPDATE sessions
    SET last_activity_at = GREATEST(last_activity_at,var_check_time),
        expires_at = session_expires_at(last_activity_at)
    WHERE session_hash = UNHEX(var_session_hash) AND service_id = var_service_id AND user_id = var_user_id
      AND expires_at > var_check_time;
    SELECT DATE_FORMAT(sessions.expires_at,'%Y-%m-%dT%H:%i:%sZ') AS expires_at,
           password_change_due(users.password_set_at, UTC_TIMESTAMP()) AS password_change_suggested
    FROM sessions JOIN users ON users.service_id = sessions.service_id AND users.user_id = sessions.user_id
    WHERE sessions.session_hash = UNHEX(var_session_hash)
      AND sessions.service_id = var_service_id AND sessions.user_id = var_user_id
      AND sessions.expires_at > var_check_time;
END$$
