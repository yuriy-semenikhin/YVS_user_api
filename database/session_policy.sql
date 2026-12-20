CREATE FUNCTION session_expires_at(activity_time DATETIME(6))
RETURNS DATETIME(6) DETERMINISTIC NO SQL
RETURN activity_time + INTERVAL 15 DAY$$

CREATE FUNCTION password_change_due(password_time DATETIME, evaluation_time DATETIME)
RETURNS BOOLEAN DETERMINISTIC NO SQL
RETURN password_time + INTERVAL 6 MONTH <= evaluation_time$$
