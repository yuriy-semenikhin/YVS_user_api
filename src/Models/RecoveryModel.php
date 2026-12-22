<?php
declare(strict_types=1);

final class RecoveryModel
{
    public function __construct(private DB_class $database) {}

    /** Return the registered contact and token generation only for a verified active service. */
    public function verify_recovery_password(string $service_id, string $password): array
    {
        return $this->database->fetch_procedure_row(
            'procedure_verify_recovery_password', $service_id, $password
        );
    }

    /** Save the digest for the verified generation. Return the UTC deadline and change count. A stale generation changes nothing. */
    public function save_service_recovery_code(
        string $service_id,
        int $expected_generation,
        string $recovery_code_hash
    ): array {
        return $this->database->fetch_procedure_row(
            'procedure_save_service_recovery_code', $service_id, $expected_generation, $recovery_code_hash
        );
    }

    /** Consume the unexpired code and replace the old credentials in one conditional update. */
    public function redeem_service_recovery_code(
        string $service_id,
        string $recovery_code_hash,
        string $new_token_hash,
        string $encrypted_service_token
    ): array {
        return $this->database->fetch_procedure_row(
            'procedure_redeem_service_recovery_code',
            $service_id, $recovery_code_hash, $new_token_hash, $encrypted_service_token
        );
    }
}
