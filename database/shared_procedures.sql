CREATE PROCEDURE procedure_record_rate_limit_attempt(
    IN var_attempt_bucket_hash CHAR(64),
    IN var_maximum_attempts INT
)
BEGIN
    DELETE FROM attempts WHERE window_started_at < UTC_TIMESTAMP() - INTERVAL 1 DAY LIMIT 20;
    INSERT INTO attempts (attempt_bucket_hash, window_started_at, attempt_count)
    VALUES (UNHEX(var_attempt_bucket_hash), UTC_TIMESTAMP(), 1)
    ON DUPLICATE KEY UPDATE
        attempt_count = IF(window_started_at <= UTC_TIMESTAMP() - INTERVAL 5 MINUTE, 1, attempt_count + 1),
        window_started_at = IF(attempt_count = 1, UTC_TIMESTAMP(), window_started_at);

    SELECT attempt_count <= var_maximum_attempts AS allowed
    FROM attempts WHERE attempt_bucket_hash = UNHEX(var_attempt_bucket_hash);
END$$
