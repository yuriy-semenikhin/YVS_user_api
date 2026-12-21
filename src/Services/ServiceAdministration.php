<?php
declare(strict_types=1);

final class ServiceAdministration
{
    public function __construct(private ServiceAdministrationModel $model, private string $encryption_key) {}

    public function list_services(): array
    {
        return $this->model->list_service_requests_and_accounts();
    }

    public function approve_service_request(string $service_id): string
    {
        return $this->issue_service_token($this->model->approve_service_request(...), $service_id);
    }

    public function enable_service(string $service_id): string
    {
        return $this->issue_service_token($this->model->enable_service(...), $service_id);
    }

    public function reset_service_token(string $service_id): string
    {
        return $this->issue_service_token($this->model->reset_service_token(...), $service_id);
    }

    /** Release the new token only when MySQL accepts the requested state transition. */
    private function issue_service_token(callable $save_token, string $service_id): string
    {
        [$token, $token_hash, $encrypted_token] = ServiceToken::issue($this->encryption_key);
        $this->require_service_change($save_token($service_id, $token_hash, $encrypted_token));
        return $token;
    }

    public function reject_service_request(string $service_id): void
    {
        $this->require_service_change($this->model->reject_service_request($service_id));
    }

    public function disable_service(string $service_id): void
    {
        $this->require_service_change($this->model->disable_service($service_id));
    }

    public function set_service_allowed_networks(string $service_id, string $networks): void
    {
        $this->require_service_change($this->model->set_service_allowed_networks($service_id, $networks));
    }

    /** Reject stale or invalid transitions so the page cannot report a false success. */
    private function require_service_change(bool $changed): void
    {
        if (!$changed) {
            throw new Problem('invalid_transition', 409);
        }
    }
}
