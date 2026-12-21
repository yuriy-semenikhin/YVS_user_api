CREATE PROCEDURE procedure_verify_administrator_password(
    IN var_administrator_login VARCHAR(80),
    IN var_password BLOB
)
BEGIN
    SELECT 1 AS authenticated FROM administrators
    WHERE administrator_login = var_administrator_login
      AND password_hash = derive_password_digest(var_password, password_salt);
END$$

CREATE PROCEDURE procedure_list_service_requests_and_accounts()
BEGIN
    SELECT service_id,service_name,recovery_email,service_state,allowed_networks FROM services ORDER BY service_id DESC;
END$$

CREATE PROCEDURE procedure_set_service_allowed_networks(
    IN var_service_id BIGINT UNSIGNED,
    IN var_allowed_networks TEXT
)
BEGIN
    UPDATE services
    SET allowed_networks = var_allowed_networks,
        generation = generation + 1
    WHERE service_id = var_service_id;
    SELECT ROW_COUNT() AS changed;
END$$

CREATE PROCEDURE procedure_disable_service(
    IN var_service_id BIGINT UNSIGNED
)
BEGIN
    UPDATE services
    SET service_state = 'disabled', current_token_hash = NULL, previous_token_hash = NULL,
        encrypted_service_token = NULL, recovery_code_hash = NULL, recovery_expires_at = NULL,
        generation = generation + 1
    WHERE service_id = var_service_id AND service_state = 'active';
    SELECT ROW_COUNT() AS changed;
END$$

CREATE PROCEDURE procedure_reject_service_request(
    IN var_service_id BIGINT UNSIGNED
)
BEGIN
    UPDATE services
    SET service_state = 'rejected', current_token_hash = NULL, previous_token_hash = NULL,
        encrypted_service_token = NULL, recovery_code_hash = NULL, recovery_expires_at = NULL,
        generation = generation + 1
    WHERE service_id = var_service_id AND service_state = 'pending';
    SELECT ROW_COUNT() AS changed;
END$$

CREATE PROCEDURE procedure_approve_service_request(
    IN var_service_id BIGINT UNSIGNED,
    IN var_new_token_hash CHAR(64),
    IN var_encrypted_service_token VARCHAR(192)
)
BEGIN
    UPDATE services
    SET service_state = 'active', current_token_hash = UNHEX(var_new_token_hash),
        previous_token_hash = NULL, encrypted_service_token = var_encrypted_service_token,
        token_issued_at = UTC_TIMESTAMP(6), recovery_code_hash = NULL, recovery_expires_at = NULL,
        generation = generation + 1
    WHERE service_id = var_service_id AND service_state = 'pending';
    SELECT ROW_COUNT() AS changed;
END$$

CREATE PROCEDURE procedure_enable_service(
    IN var_service_id BIGINT UNSIGNED,
    IN var_new_token_hash CHAR(64),
    IN var_encrypted_service_token VARCHAR(192)
)
BEGIN
    UPDATE services
    SET service_state = 'active', current_token_hash = UNHEX(var_new_token_hash),
        previous_token_hash = NULL, encrypted_service_token = var_encrypted_service_token,
        token_issued_at = UTC_TIMESTAMP(6), recovery_code_hash = NULL, recovery_expires_at = NULL,
        generation = generation + 1
    WHERE service_id = var_service_id AND service_state = 'disabled';
    SELECT ROW_COUNT() AS changed;
END$$

CREATE PROCEDURE procedure_reset_service_token(
    IN var_service_id BIGINT UNSIGNED,
    IN var_new_token_hash CHAR(64),
    IN var_encrypted_service_token VARCHAR(192)
)
BEGIN
    UPDATE services
    SET service_state = 'active', current_token_hash = UNHEX(var_new_token_hash),
        previous_token_hash = NULL, encrypted_service_token = var_encrypted_service_token,
        token_issued_at = UTC_TIMESTAMP(6), recovery_code_hash = NULL, recovery_expires_at = NULL,
        generation = generation + 1
    WHERE service_id = var_service_id AND service_state = 'active';
    SELECT ROW_COUNT() AS changed;
END$$
