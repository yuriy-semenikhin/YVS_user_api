CREATE PROCEDURE procedure_verify_administrator_password(
    IN `$administrator_login` VARCHAR(80),
    IN supplied_password BLOB
)
BEGIN
    SELECT 1 AS authenticated FROM administrators
    WHERE login = `$administrator_login`
      AND password_hash = derive_password_digest(supplied_password, password_salt);
END$$

CREATE PROCEDURE procedure_list_service_requests_and_accounts()
BEGIN
    SELECT id,name,email,state,networks FROM services ORDER BY id DESC;
END$$

CREATE PROCEDURE procedure_set_service_allowed_networks(
    IN `$service_id` BIGINT UNSIGNED,
    IN `$allowed_networks` TEXT
)
BEGIN
    UPDATE services
    SET networks = `$allowed_networks`,
        generation = generation + 1
    WHERE id = `$service_id`;
    SELECT ROW_COUNT() AS changed;
END$$

CREATE PROCEDURE procedure_disable_service(
    IN `$service_id` BIGINT UNSIGNED
)
BEGIN
    UPDATE services
    SET state = 'disabled', current_token_hash = NULL, previous_token_hash = NULL,
        encrypted_service_token = NULL, recovery_code_hash = NULL, recovery_expires_at = NULL,
        generation = generation + 1
    WHERE id = `$service_id` AND state = 'active';
    SELECT ROW_COUNT() AS changed;
END$$

CREATE PROCEDURE procedure_reject_service_request(
    IN `$service_id` BIGINT UNSIGNED
)
BEGIN
    UPDATE services
    SET state = 'rejected', current_token_hash = NULL, previous_token_hash = NULL,
        encrypted_service_token = NULL, recovery_code_hash = NULL, recovery_expires_at = NULL,
        generation = generation + 1
    WHERE id = `$service_id` AND state = 'pending';
    SELECT ROW_COUNT() AS changed;
END$$

CREATE PROCEDURE procedure_approve_service_request(
    IN `$service_id` BIGINT UNSIGNED,
    IN `$new_token_hash` CHAR(64),
    IN `$encrypted_token` VARCHAR(192)
)
BEGIN
    UPDATE services
    SET state = 'active', current_token_hash = UNHEX(`$new_token_hash`),
        previous_token_hash = NULL, encrypted_service_token = `$encrypted_token`,
        token_issued_at = UTC_TIMESTAMP(6), recovery_code_hash = NULL, recovery_expires_at = NULL,
        generation = generation + 1
    WHERE id = `$service_id` AND state = 'pending';
    SELECT ROW_COUNT() AS changed;
END$$

CREATE PROCEDURE procedure_enable_service(
    IN `$service_id` BIGINT UNSIGNED,
    IN `$new_token_hash` CHAR(64),
    IN `$encrypted_token` VARCHAR(192)
)
BEGIN
    UPDATE services
    SET state = 'active', current_token_hash = UNHEX(`$new_token_hash`),
        previous_token_hash = NULL, encrypted_service_token = `$encrypted_token`,
        token_issued_at = UTC_TIMESTAMP(6), recovery_code_hash = NULL, recovery_expires_at = NULL,
        generation = generation + 1
    WHERE id = `$service_id` AND state = 'disabled';
    SELECT ROW_COUNT() AS changed;
END$$

CREATE PROCEDURE procedure_reset_service_token(
    IN `$service_id` BIGINT UNSIGNED,
    IN `$new_token_hash` CHAR(64),
    IN `$encrypted_token` VARCHAR(192)
)
BEGIN
    UPDATE services
    SET state = 'active', current_token_hash = UNHEX(`$new_token_hash`),
        previous_token_hash = NULL, encrypted_service_token = `$encrypted_token`,
        token_issued_at = UTC_TIMESTAMP(6), recovery_code_hash = NULL, recovery_expires_at = NULL,
        generation = generation + 1
    WHERE id = `$service_id` AND state = 'active';
    SELECT ROW_COUNT() AS changed;
END$$
