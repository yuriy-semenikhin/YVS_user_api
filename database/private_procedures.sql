CREATE PROCEDURE procedure_derive_new_password(
    IN new_password BLOB,
    OUT new_salt BINARY(32),
    OUT new_digest BINARY(32)
)
BEGIN
    IF new_password IS NULL OR OCTET_LENGTH(new_password) NOT BETWEEN 12 AND 1024 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'password_length';
    END IF;
    -- The timestamp records creation context. Random bytes supply uniqueness
    -- even when several accounts register in the same microsecond.
    SET new_salt = UNHEX(SHA2(CONCAT(UTC_TIMESTAMP(6), RANDOM_BYTES(32)), 256));
    SET new_digest = derive_password_digest(new_password, new_salt);
END$$

CREATE PROCEDURE procedure_create_first_administrator(
    IN administrator_login VARCHAR(80),
    IN new_password BLOB
)
BEGIN
    DECLARE new_salt BINARY(32);
    DECLARE new_digest BINARY(32);
    CALL procedure_derive_new_password(new_password, new_salt, new_digest);
    INSERT INTO administrators(login, password_salt, password_hash)
    VALUES (administrator_login, new_salt, new_digest);
END$$
