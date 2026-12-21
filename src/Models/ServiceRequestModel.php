<?php
declare(strict_types=1);

final class ServiceRequestModel
{
    public function __construct(private DB_class $database) {}

    /** Treat a duplicate contact as an existing request. Propagate all other database failures. */
    public function add_new_service_request(string $name, string $email, string $password, string $networks): void
    {
        try {
            $this->database->call_stored_procedure(
                'procedure_add_new_service_request', $name, $email, $password, $networks
            );
        } catch (mysqli_sql_exception $error) {
            if ($error->getCode() !== 1062) {
                throw $error;
            }
        }
    }
}
