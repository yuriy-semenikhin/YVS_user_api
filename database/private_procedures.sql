CREATE PROCEDURE procedure_derive_new_password(
    IN var_password BLOB,
    OUT var_password_salt BINARY(32),
    OUT var_password_hash BINARY(32)
)
BEGIN
    -- Validate password bytes and return a new salt and digest through OUT parameters. Invalid lengths fail.
    IF var_password IS NULL OR OCTET_LENGTH(var_password) NOT BETWEEN 12 AND 1024 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'password_length';
    END IF;
    -- The timestamp records creation context. Random bytes supply uniqueness
    -- even when several accounts register in the same microsecond.
    SET var_password_salt = UNHEX(SHA2(CONCAT(UTC_TIMESTAMP(6), RANDOM_BYTES(32)), 256));
    SET var_password_hash = derive_password_digest(var_password, var_password_salt);
END$$

CREATE PROCEDURE procedure_create_first_administrator(
    IN var_administrator_login VARCHAR(80),
    IN var_password BLOB
)
BEGIN
    -- Insert the supplied login and salted password during setup. Duplicate logins fail. No result rows.
    DECLARE var_password_salt BINARY(32);
    DECLARE var_password_hash BINARY(32);
    CALL procedure_derive_new_password(var_password, var_password_salt, var_password_hash);
    INSERT INTO administrators(administrator_login, password_salt, password_hash)
    VALUES (var_administrator_login, var_password_salt, var_password_hash);
END$$
