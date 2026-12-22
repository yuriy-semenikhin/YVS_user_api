CREATE TABLE services (
    service_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    service_name VARCHAR(120) NOT NULL,
    recovery_email VARCHAR(254) CHARACTER SET ascii NOT NULL,
    password_salt BINARY(32) NOT NULL,
    password_hash BINARY(32) NOT NULL,
    service_state ENUM('pending','active','disabled','rejected') NOT NULL DEFAULT 'pending',
    allowed_networks TEXT NOT NULL,
    current_token_hash BINARY(32),
    previous_token_hash BINARY(32),
    previous_token_expires_at DATETIME(6),
    encrypted_service_token VARCHAR(192),
    token_issued_at DATETIME(6),
    generation BIGINT UNSIGNED NOT NULL DEFAULT 0,
    recovery_code_hash BINARY(32),
    recovery_expires_at DATETIME(6),
    UNIQUE KEY (service_name,recovery_email)
) ENGINE=InnoDB$$

CREATE TABLE administrators (
    administrator_login VARCHAR(80) PRIMARY KEY,
    password_salt BINARY(32) NOT NULL,
    password_hash BINARY(32) NOT NULL
) ENGINE=InnoDB$$

CREATE TABLE users (
    service_id BIGINT UNSIGNED NOT NULL,
    user_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    password_salt BINARY(32) NOT NULL,
    password_hash BINARY(32) NOT NULL,
    password_set_at DATETIME NOT NULL,
    last_session_cleanup_at DATETIME,
    PRIMARY KEY(service_id,user_id),
    FOREIGN KEY (service_id) REFERENCES services(service_id)
) ENGINE=InnoDB$$

CREATE TABLE sessions (
    service_id BIGINT UNSIGNED NOT NULL,
    user_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    session_hash BINARY(32) PRIMARY KEY,
    last_activity_at DATETIME(6) NOT NULL,
    expires_at DATETIME(6) NOT NULL,
    INDEX (service_id,user_id,expires_at),
    FOREIGN KEY (service_id,user_id) REFERENCES users(service_id,user_id)
) ENGINE=InnoDB$$

CREATE TABLE attempts (
    attempt_bucket_hash BINARY(32) PRIMARY KEY,
    window_started_at DATETIME NOT NULL,
    attempt_count INT UNSIGNED NOT NULL,
    INDEX(window_started_at)
) ENGINE=InnoDB$$
