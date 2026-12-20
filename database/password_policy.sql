CREATE FUNCTION derive_password_digest(password_bytes BLOB, account_salt BINARY(32))
RETURNS BINARY(32) DETERMINISTIC NO SQL
BEGIN
    -- RFC 8018 section 5.2. A 32-byte result needs only block number one.
    DECLARE key_block BINARY(64);
    DECLARE inner_pad BINARY(64);
    DECLARE outer_pad BINARY(64);
    DECLARE current_block VARBINARY(36);
    DECLARE digest BINARY(32) DEFAULT REPEAT(X'00', 32);
    DECLARE rounds_remaining INT DEFAULT 600000;

    IF password_bytes IS NULL OR account_salt IS NULL OR OCTET_LENGTH(password_bytes) > 1024 THEN
        RETURN NULL;
    END IF;

    -- HMAC normalizes long keys first. BINARY(64) pads shorter keys with zeroes.
    IF OCTET_LENGTH(password_bytes) > 64 THEN
        SET key_block = UNHEX(SHA2(password_bytes, 256));
    ELSE
        SET key_block = password_bytes;
    END IF;
    SET inner_pad = key_block ^ REPEAT(X'36', 64);
    SET outer_pad = key_block ^ REPEAT(X'5C', 64);

    -- Keep all values binary so XOR operates on every byte, including zeros.
    SET current_block = CONCAT(account_salt, X'00000001');
    WHILE rounds_remaining > 0 DO
        SET current_block = UNHEX(SHA2(CONCAT(outer_pad,
            UNHEX(SHA2(CONCAT(inner_pad, current_block), 256))), 256));
        SET digest = digest ^ current_block;
        SET rounds_remaining = rounds_remaining - 1;
    END WHILE;
    RETURN digest;
END$$
