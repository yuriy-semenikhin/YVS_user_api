<?php
declare(strict_types=1);

final class ServiceAdministrationModel
{
    public function __construct(private DB_class $database) {}

    /** Return all services visible to the administrator without credential fields. */
    public function list_service_requests_and_accounts(): array
    {
        return $this->database->call_stored_procedure('procedure_list_service_requests_and_accounts');
    }

    /** Activate a pending request and store its first token. False means no change. */
    public function approve_service_request(
        string $service_id,
        string $new_token_hash,
        string $encrypted_service_token
    ): bool {
        $service_change = $this->database->fetch_procedure_row(
            'procedure_approve_service_request', $service_id, $new_token_hash, $encrypted_service_token
        );
        return (bool)$service_change['changed'];
    }

    /** Issue fresh credentials only for a disabled service. False means no change. */
    public function enable_service(
        string $service_id,
        string $new_token_hash,
        string $encrypted_service_token
    ): bool {
        $service_change = $this->database->fetch_procedure_row(
            'procedure_enable_service', $service_id, $new_token_hash, $encrypted_service_token
        );
        return (bool)$service_change['changed'];
    }

    /** Immediately replace the credentials of an active service. False means no change. */
    public function reset_service_token(
        string $service_id,
        string $new_token_hash,
        string $encrypted_service_token
    ): bool {
        $service_change = $this->database->fetch_procedure_row(
            'procedure_reset_service_token', $service_id, $new_token_hash, $encrypted_service_token
        );
        return (bool)$service_change['changed'];
    }

    /** Reject only a pending request, clearing any credential material. False means no change. */
    public function reject_service_request(string $service_id): bool
    {
        $service_change = $this->database->fetch_procedure_row('procedure_reject_service_request', $service_id);
        return (bool)$service_change['changed'];
    }

    /** Revoke tokens and recovery codes when disabling an active service. False means no change. */
    public function disable_service(string $service_id): bool
    {
        $service_change = $this->database->fetch_procedure_row('procedure_disable_service', $service_id);
        return (bool)$service_change['changed'];
    }

    /** Store the validated allowlist and invalidate stale rotation attempts. False means no change. */
    public function set_service_allowed_networks(string $service_id, string $allowed_networks): bool
    {
        $service_change = $this->database->fetch_procedure_row(
            'procedure_set_service_allowed_networks', $service_id, $allowed_networks
        );
        return (bool)$service_change['changed'];
    }
}
