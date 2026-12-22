<?php
declare(strict_types=1);

final class ServiceAdministration
{
    /** Keep the model and key for later commands. Construction reads no service data. */
    public function __construct(private ServiceAdministrationModel $model, private string $encryption_key) {}

    /** Read all requests and accounts without credentials or state changes. No filters apply. */
    public function list_service_requests_and_accounts(): array
    {
        return $this->model->list_service_requests_and_accounts();
    }

    /** Activate the pending service ID and return its first token. A stale ID raises 409. */
    public function approve_service_request(string $service_id): string
    {
        return $this->issue_service_token($this->model->approve_service_request(...), $service_id);
    }

    /** Reactivate a disabled service ID and return a fresh token. Other states raise 409. */
    public function enable_service(string $service_id): string
    {
        return $this->issue_service_token($this->model->enable_service(...), $service_id);
    }

    /** Replace both tokens and cancel recovery for an active ID. Return the new token or raise 409. */
    public function reset_service_token(string $service_id): string
    {
        return $this->issue_service_token($this->model->reset_service_token(...), $service_id);
    }

    /** Pass the ID and sealed credentials to the model callback. Return plaintext only after a successful write. */
    private function issue_service_token(callable $save_token, string $service_id): string
    {
        [$service_token, $new_token_hash, $encrypted_service_token] = ServiceToken::issue_service_token($this->encryption_key);
        $this->require_service_change($save_token($service_id, $new_token_hash, $encrypted_service_token));
        return $service_token;
    }

    /** Mark the pending ID rejected and clear credentials. Return nothing or raise 409 on conflict. */
    public function reject_service_request(string $service_id): void
    {
        $this->require_service_change($this->model->reject_service_request($service_id));
    }

    /** Revoke tokens and recovery for the active ID. Return nothing or raise 409 on conflict. */
    public function disable_service(string $service_id): void
    {
        $this->require_service_change($this->model->disable_service($service_id));
    }

    /** Save the validated list for this ID and advance its generation. Return nothing or raise 409 if absent. */
    public function set_service_allowed_networks(string $service_id, string $allowed_networks): void
    {
        $this->require_service_change($this->model->set_service_allowed_networks($service_id, $allowed_networks));
    }

    /** Return silently for a changed row. Raise 409 for a stale transition so the page cannot report success. */
    private function require_service_change(bool $changed): void
    {
        if (!$changed) {
            throw new Problem('invalid_transition', 409);
        }
    }
}
