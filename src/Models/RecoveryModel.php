<?php
declare(strict_types=1);

final class RecoveryModel
{
    public function __construct(private DB_class $database) {}

    /** Return the registered contact and token generation only for a verified active service. */
    public function verify_recovery_password(string $service_id, string $password): array
    {
        return $this->database->fetch_procedure_row('procedure_verify_recovery_password', $service_id, $password);
    }

    /** Bind the code digest to the verified generation so a concurrent reset invalidates the request. */
    public function save_service_recovery_code(string $service_id, int $generation, string $code_hash): array
    {
        return $this->database->fetch_procedure_row(
            'procedure_save_service_recovery_code', $service_id, $generation, $code_hash
        );
    }

    /** Consume the unexpired code and replace the old credentials in one conditional update. */
    public function redeem_service_recovery_code(string $service_id, string $code_hash, string $token_hash, string $encrypted_token): array
    {
        return $this->database->fetch_procedure_row(
            'procedure_redeem_service_recovery_code', $service_id, $code_hash, $token_hash, $encrypted_token
        );
    }
}
