CREATE FUNCTION session_expires_at(activity_time DATETIME(6))
RETURNS DATETIME(6) READS SQL DATA
RETURN activity_time + INTERVAL required_setting('session_lifetime_days') DAY$$

CREATE FUNCTION password_change_due(password_time DATETIME, evaluation_time DATETIME)
RETURNS BOOLEAN READS SQL DATA
RETURN password_time + INTERVAL required_setting('password_change_advice_months') MONTH <= evaluation_time$$
