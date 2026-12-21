<?php
declare(strict_types=1);

final class UserRegistration
{
    public function __construct(private UserModel $model) {}

    /** Generate the public identifier and return the procedure’s JSON without starting a session. */
    public function register_user(string $service_id, string $password): string
    {
        PasswordPolicy::validate_new_password($password);
        $user_id = bin2hex(random_bytes(16));
        $registration = $this->model->add_new_user(
            $service_id, $user_id, $password
        );
        return $registration['payload'];
    }
}
