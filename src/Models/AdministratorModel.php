<?php
declare(strict_types=1);

final class AdministratorModel
{
    public function __construct(private DB_class $database) {}

    /** Read the mandatory idle timeout in seconds. A missing setting fails the request. */
    public function get_administrator_idle_timeout(): int
    {
        $policy = $this->database->fetch_procedure_row('procedure_get_administrator_idle_timeout');
        return $policy['administrator_idle_timeout_seconds'];
    }

    /** A missing row means authentication failed. No password material leaves MySQL. */
    public function verify_administrator_password(string $administrator_login, string $password): array
    {
        return $this->database->fetch_procedure_row(
            'procedure_verify_administrator_password', $administrator_login, $password
        );
    }
}
