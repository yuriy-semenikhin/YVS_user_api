<?php
declare(strict_types=1);

final class ServiceTokenRecovery
{
    public function __construct(
        private DB_class $database,
        private string $encryption_key,
        private RecoveryEmail $email
    ) {}

    /** Send a single-use link only if the verified service generation still matches. */
    public function request_confirmation(string $service_id, string $password): void
    {
        (new RequestRateLimiter($this->database))->enforce_attempt_limit('recovery', 5);
        $contact = $this->database->fetch_procedure_row('procedure_verify_recovery_password', $service_id, $password);
        if (!$contact) {
            return;
        }
        $code = RandomToken::generate();
        $request = $this->database->fetch_procedure_row(
            'procedure_save_service_recovery_code', $service_id, $contact['generation'], hash('sha256', $code)
        );
        if ($request['changed']) {
            $this->email->send_confirmation_link($contact['email'], $service_id, $code);
        }
    }

    /** Consume the code and return the new token only after MySQL revokes prior access. */
    public function confirm_replacement(string $service_id, string $code): string
    {
        (new RequestRateLimiter($this->database))->enforce_attempt_limit('confirm', 15);
        [$token, $token_hash, $encrypted_token] = ServiceToken::issue($this->encryption_key);
        $result = $this->database->fetch_procedure_row(
            'procedure_redeem_service_recovery_code', $service_id, hash('sha256', $code), $token_hash, $encrypted_token
        );
        if (!$result['changed']) {
            throw new Problem('invalid_or_expired_link', 400);
        }
        return $token;
    }
}
