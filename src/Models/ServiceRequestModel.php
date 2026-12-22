<?php
declare(strict_types=1);

final class ServiceRequestModel
{
    public function __construct(private DB_class $database) {}

    /** Return false only for a duplicate service name AND recovery email. Other failures propagate. */
    public function add_new_service_request(
        string $service_name,
        string $recovery_email,
        string $password,
        string $allowed_networks
    ): bool {
        try {
            $this->database->call_stored_procedure(
                'procedure_add_new_service_request', $service_name, $recovery_email, $password, $allowed_networks
            );
            return true;
        } catch (mysqli_sql_exception $error) {
            if ($error->getCode() !== 1062) {
                throw $error;
            }
            return false;
        }
    }
}
