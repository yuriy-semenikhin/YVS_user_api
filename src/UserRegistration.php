<?php
declare(strict_types=1);

final class UserRegistration
{
    public function __construct(private DB_class $database) {}

    /** Generate the public identifier and return the procedure’s JSON without starting a session. */
    public function register_user(string $service_id, string $password): string
    {
        PasswordPolicy::validate_new_password($password);
        $user_id = bin2hex(random_bytes(16));
        $registration = $this->database->fetch_procedure_row(
            'procedure_add_new_user', $service_id, $user_id, $password
        );
        return $registration['payload'];
    }
}
