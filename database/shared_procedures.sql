CREATE PROCEDURE procedure_record_rate_limit_attempt(
    IN var_attempt_bucket_hash CHAR(64),
    IN var_attempt_type VARCHAR(32)
)
BEGIN
    -- Count this client bucket, return allowed and delete up to 20 stale buckets.
    DECLARE var_window INT UNSIGNED DEFAULT required_setting('rate_limit_window_seconds');
    DECLARE var_limit INT UNSIGNED DEFAULT required_setting(CONCAT(var_attempt_type, '_attempt_limit'));
    -- Keep the old one-day retention floor without deleting a longer active window.
    DELETE FROM attempts WHERE window_started_at < UTC_TIMESTAMP() - INTERVAL GREATEST(86400, var_window) SECOND LIMIT 20;
    INSERT INTO attempts (attempt_bucket_hash, window_started_at, attempt_count)
    VALUES (UNHEX(var_attempt_bucket_hash), UTC_TIMESTAMP(), 1)
    ON DUPLICATE KEY UPDATE
        attempt_count = IF(window_started_at <= UTC_TIMESTAMP() - INTERVAL var_window SECOND, 1, attempt_count + 1),
        window_started_at = IF(attempt_count = 1, UTC_TIMESTAMP(), window_started_at);

    SELECT attempt_count <= var_limit AS allowed
    FROM attempts WHERE attempt_bucket_hash = UNHEX(var_attempt_bucket_hash);
END$$
