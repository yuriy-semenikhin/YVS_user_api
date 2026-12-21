<?php
declare(strict_types=1);

final class AdministratorModel
{
    public function __construct(private DB_class $database) {}

    /** A missing row means authentication failed. No password material leaves MySQL. */
    public function verify_administrator_password(string $administrator_login, string $password): array
    {
        return $this->database->fetch_procedure_row(
            'procedure_verify_administrator_password', $administrator_login, $password
        );
    }
}
