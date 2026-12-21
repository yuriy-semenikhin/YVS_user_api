<?php
declare(strict_types=1);

final class ServiceRequestModel
{
    public function __construct(private DB_class $database) {}

    /** Treat a duplicate contact as an existing request. Propagate all other database failures. */
    public function add_new_service_request(
        string $service_name,
        string $recovery_email,
        string $password,
        string $allowed_networks
    ): void {
        try {
            $this->database->call_stored_procedure(
                'procedure_add_new_service_request', $service_name, $recovery_email, $password, $allowed_networks
            );
        } catch (mysqli_sql_exception $error) {
            if ($error->getCode() !== 1062) {
                throw $error;
            }
        }
    }
}
