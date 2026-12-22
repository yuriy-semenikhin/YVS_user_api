<?php
declare(strict_types=1);

final class ServiceTokenRecovery
{
    public function __construct(
        private RecoveryModel $model,
        private RequestRateLimiter $limiter,
        private string $encryption_key,
        private RecoveryEmail $recovery_mailer
    ) {}

    /** Send a single-use link only if the verified service generation still matches. */
    public function request_confirmation(string $service_id, string $password): void
    {
        $this->limiter->enforce_attempt_limit('recovery');
        $contact = $this->model->verify_recovery_password($service_id, $password);
        if (!$contact) {
            return;
        }
        $recovery_code = RandomToken::generate();
        $recovery_request = $this->model->save_service_recovery_code(
            $service_id, $contact['generation'], hash('sha256', $recovery_code)
        );
        if ($recovery_request['changed']) {
            $this->recovery_mailer->send_confirmation_link(
                $contact['recovery_email'], $service_id, $recovery_code, $recovery_request['recovery_expires_at']
            );
        }
    }

    /** Consume the code and return the new token only after MySQL revokes prior access. */
    public function confirm_replacement(string $service_id, string $recovery_code): string
    {
        $this->limiter->enforce_attempt_limit('confirm');
        [$service_token, $new_token_hash, $encrypted_service_token] = ServiceToken::issue_service_token($this->encryption_key);
        $redemption = $this->model->redeem_service_recovery_code(
            $service_id, hash('sha256', $recovery_code), $new_token_hash, $encrypted_service_token
        );
        if (!$redemption['changed']) {
            throw new Problem('invalid_or_expired_link', 400);
        }
        return $service_token;
    }
}
