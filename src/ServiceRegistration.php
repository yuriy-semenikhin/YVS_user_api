<?php
declare(strict_types=1);

final class ServiceRegistration
{
    public function __construct(private DB_class $database) {}

    /** Treat duplicate requests like new submissions to avoid revealing registered contacts. */
    public function submit_service_request(string $name, string $email, string $password, string $networks): void
    {
        (new RequestRateLimiter($this->database))->enforce_attempt_limit('registration', 10);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '') {
            throw new Problem('invalid_contact', 422);
        }
        PasswordPolicy::validate_new_password($password);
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
