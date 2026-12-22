<?php
declare(strict_types=1);

final class ServiceRegistration
{
    public function __construct(private ServiceRequestModel $model, private RequestRateLimiter $limiter) {}

    /** Validate and submit the request. Keep the public notice identical for a duplicate name and email pair. */
    public function submit_service_request(
        string $service_name,
        string $recovery_email,
        string $password,
        string $allowed_networks
    ): void {
        $this->limiter->enforce_attempt_limit('registration');
        if (!filter_var($recovery_email, FILTER_VALIDATE_EMAIL) || $service_name === '') {
            throw new Problem('invalid_contact', 422);
        }
        PasswordPolicy::validate_new_password($password);
        $created = $this->model->add_new_service_request($service_name, $recovery_email, $password, $allowed_networks);
        if (!$created) {
            // Complete normally so the response cannot reveal an existing contact.
            return;
        }
    }
}
