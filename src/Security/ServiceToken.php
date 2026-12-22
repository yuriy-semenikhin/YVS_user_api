<?php
declare(strict_types=1);

final class ServiceToken
{
    /** The digest authenticates requests. The sealed copy supports overlap retries. */
    public static function issue_service_token(string $encryption_key): array
    {
        $service_token = RandomToken::generate();
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return [$service_token, hash('sha256', $service_token),
            base64_encode($nonce . sodium_crypto_secretbox($service_token, $nonce, hex2bin($encryption_key)))];
    }

    /** Authenticate the sealed replacement before exposing it to a retrying client. */
    public static function decrypt(string $encrypted_service_token, string $encryption_key): string
    {
        $ciphertext_with_nonce = base64_decode($encrypted_service_token, true);
        $nonce_length = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
        if ($ciphertext_with_nonce === false || strlen($ciphertext_with_nonce) <= $nonce_length) {
            throw new RuntimeException('Invalid token envelope');
        }
        $nonce = substr($ciphertext_with_nonce, 0, $nonce_length);
        $ciphertext = substr($ciphertext_with_nonce, $nonce_length);
        $service_token = sodium_crypto_secretbox_open($ciphertext, $nonce, hex2bin($encryption_key));
        if ($service_token === false) {
            throw new RuntimeException();
        }
        return $service_token;
    }
}
