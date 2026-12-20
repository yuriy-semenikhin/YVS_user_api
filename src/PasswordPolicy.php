<?php
declare(strict_types=1);

final class PasswordPolicy
{
    /** Reject invalid byte lengths before sending a new password to MySQL. */
    public static function validate_new_password(string $password): void
    {
        if (strlen($password) < 12 || strlen($password) > 1024) {
            throw new Problem('password_length', 422);
        }
    }
}
