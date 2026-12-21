<?php
declare(strict_types=1);

final class ServiceAccessModel
{
    public function __construct(private DB_class $database) {}

    /** Read the generation, network restrictions and any sealed replacement for the overlap window. */
    public function get_service_token_access(string $service_id, string $presented_token_hash): array
    {
        return $this->database->fetch_procedure_row(
            'procedure_get_service_token_access', $service_id, $presented_token_hash
        );
    }

    /** Replace the presented generation only if another request has not already rotated it. */
    public function rotate_service_token(
        string $service_id,
        int $expected_generation,
        string $presented_token_hash,
        string $new_token_hash,
        string $encrypted_service_token
    ): array {
        return $this->database->fetch_procedure_row(
            'procedure_rotate_service_token',
            $service_id, $expected_generation, $presented_token_hash,
            $new_token_hash, $encrypted_service_token
        );
    }
}
