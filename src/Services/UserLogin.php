<?php
declare(strict_types=1);

final class UserLogin
{
    public function __construct(private UserModel $model, private UserSessions $sessions) {}

    /** Start a session only after MySQL verifies the password within this service. */
    public function authenticate_user(string $service_id, string $user_id, string $password): array
    {
        $verified_user = $this->model->verify_user_password($service_id, $user_id, $password);
        if (!$verified_user) {
            throw new Problem('invalid_credentials', 401);
        }
        $this->sessions->delete_expired_user_sessions_if_due($service_id, $user_id);
        return $this->sessions->add_new_user_session($service_id, $user_id, (bool)$verified_user['password_change_suggested']);
    }
}
