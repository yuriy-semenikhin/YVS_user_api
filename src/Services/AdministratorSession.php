<?php
declare(strict_types=1);

final class AdministratorSession
{
    public function __construct(private AdministratorModel $model, private RequestRateLimiter $limiter) {}

    /** Extend an active administrator session without reviving an expired one. */
    public function refresh_if_active(): bool
    {
        $now = time();
        if (($_SESSION['administrator_expires_at'] ?? 0) <= $now) {
            unset($_SESSION['administrator_expires_at']);
            return false;
        }
        $_SESSION['administrator_expires_at'] = $now + $this->model->get_administrator_idle_timeout();
        return true;
    }

    /** Replace the session ID and form token after successful verification. */
    public function log_in(string $administrator_login, string $password): void
    {
        $this->limiter->enforce_attempt_limit('admin');
        $administrator = $this->model->verify_administrator_password($administrator_login, $password);
        if (!$administrator) {
            throw new Problem('invalid_credentials', 401);
        }
        $expires_at = time() + $this->model->get_administrator_idle_timeout();
        session_regenerate_id(true);
        $_SESSION = ['csrf_token'=>RandomToken::generate(), 'administrator_expires_at'=>$expires_at];
    }

    /** Discard administrator state before the controller redirects. */
    public function log_out(): void
    {
        $_SESSION = [];
        session_destroy();
    }
}
