<?php
declare(strict_types=1);

final class ServiceRegistration
{
    public function __construct(private ServiceRequestModel $model, private RequestRateLimiter $limiter) {}

    /** Treat duplicate requests like new submissions to avoid revealing registered contacts. */
    public function submit_service_request(string $name, string $email, string $password, string $networks): void
    {
        $this->limiter->enforce_attempt_limit('registration', 10);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '') {
            throw new Problem('invalid_contact', 422);
        }
        PasswordPolicy::validate_new_password($password);
        $this->model->add_new_service_request($name, $email, $password, $networks);
    }
}
