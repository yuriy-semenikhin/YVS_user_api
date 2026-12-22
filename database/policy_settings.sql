CREATE TABLE policy_settings (
    setting_name VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    setting_value INT UNSIGNED NOT NULL CHECK (setting_value > 0)
) ENGINE=InnoDB$$

INSERT INTO policy_settings (setting_name, setting_value) VALUES
    ('token_rotation_interval_seconds', 10800),
    ('token_overlap_seconds', 10),
    ('recovery_link_lifetime_minutes', 15),
    ('session_lifetime_days', 15),
    ('session_cleanup_interval_hours', 24),
    ('password_change_advice_months', 6),
    ('rate_limit_window_seconds', 300),
    ('password_attempt_limit', 60),
    ('admin_attempt_limit', 10),
    ('registration_attempt_limit', 10),
    ('recovery_attempt_limit', 5),
    ('confirm_attempt_limit', 15),
    ('administrator_idle_timeout_seconds', 1800)$$

-- Read one required setting. NULL in a comparison could silently skip enforcement.
CREATE FUNCTION required_setting(var_setting_name VARCHAR(64))
RETURNS INT UNSIGNED READS SQL DATA
BEGIN
    DECLARE var_value INT UNSIGNED;
    SET var_value = (SELECT setting_value FROM policy_settings WHERE setting_name = var_setting_name);
    IF var_value IS NULL OR var_value = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Missing or invalid policy setting';
    END IF;
    RETURN var_value;
END$$

-- Check both values on reads too, including after a DBA restores missing rows.
CREATE FUNCTION token_rotation_interval_seconds()
RETURNS INT UNSIGNED READS SQL DATA
BEGIN
    DECLARE var_rotation INT UNSIGNED DEFAULT required_setting('token_rotation_interval_seconds');
    IF required_setting('token_overlap_seconds') >= var_rotation THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Overlap must be shorter than rotation';
    END IF;
    RETURN var_rotation;
END$$

-- Reuse the runtime check on the new values. A signal rolls back the update.
CREATE TRIGGER validate_token_timing AFTER UPDATE ON policy_settings FOR EACH ROW
BEGIN
    IF NEW.setting_name <> OLD.setting_name THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Update only the setting value';
    END IF;
    IF NEW.setting_name IN ('token_rotation_interval_seconds', 'token_overlap_seconds') THEN
        DO token_rotation_interval_seconds();
    END IF;
END$$

-- When restoring deleted settings, validate the pair as soon as both exist.
CREATE TRIGGER validate_restored_token_timing AFTER INSERT ON policy_settings FOR EACH ROW
BEGIN
    IF NEW.setting_name IN ('token_rotation_interval_seconds', 'token_overlap_seconds')
        AND (SELECT COUNT(*) FROM policy_settings
             WHERE setting_name IN ('token_rotation_interval_seconds', 'token_overlap_seconds')) = 2 THEN
        DO token_rotation_interval_seconds();
    END IF;
END$$
