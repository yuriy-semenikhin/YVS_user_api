<?php
declare(strict_types=1);

final class UserModel
{
    public function __construct(private DB_class $database) {}

    /** Store the new account and return its public ID as database-generated JSON. */
    public function add_new_user(string $service_id, string $user_id, string $password): array
    {
        return $this->database->fetch_procedure_row(
            'procedure_add_new_user', $service_id, $user_id, $password
        );
    }

    /** Return only the password age advisory for a verified user of this service. */
    public function verify_user_password(string $service_id, string $user_id, string $password): array
    {
        return $this->database->fetch_procedure_row(
            'procedure_verify_user_password', $service_id, $user_id, $password
        );
    }
}
