<?php
declare(strict_types=1);

final class AdministratorSession
{
    public function __construct(private AdministratorModel $model, private RequestRateLimiter $limiter) {}

    /** Extend an active administrator session without reviving an expired one. */
    public function refresh_if_active(): bool
    {
        if (($_SESSION['admin'] ?? 0) <= time() - 1800) {
            return false;
        }
        $_SESSION['admin'] = time();
        return true;
    }

    /** Replace the session ID and form token after successful verification. */
    public function log_in(string $login, string $password): void
    {
        $this->limiter->enforce_attempt_limit('admin', 10);
        $administrator = $this->model->verify_administrator_password($login, $password);
        if (!$administrator) {
            throw new Problem('invalid_credentials', 401);
        }
        session_regenerate_id(true);
        $_SESSION = ['csrf'=>RandomToken::generate(), 'admin'=>time()];
    }

    /** Discard administrator state before the controller redirects. */
    public function log_out(): void
    {
        $_SESSION = [];
        session_destroy();
    }
}
