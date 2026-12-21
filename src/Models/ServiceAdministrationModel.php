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

    /** Report whether the requested transition affected the selected service. */
    public function approve_service_request(string $service_id, string $token_hash, string $encrypted_token): bool
    {
        $result = $this->database->fetch_procedure_row(
            'procedure_approve_service_request', $service_id, $token_hash, $encrypted_token
        );
        return (bool)$result['changed'];
    }

    /** Report whether the requested transition affected the selected service. */
    public function enable_service(string $service_id, string $token_hash, string $encrypted_token): bool
    {
        $result = $this->database->fetch_procedure_row(
            'procedure_enable_service', $service_id, $token_hash, $encrypted_token
        );
        return (bool)$result['changed'];
    }

    /** Report whether the requested transition affected the selected service. */
    public function reset_service_token(string $service_id, string $token_hash, string $encrypted_token): bool
    {
        $result = $this->database->fetch_procedure_row(
            'procedure_reset_service_token', $service_id, $token_hash, $encrypted_token
        );
        return (bool)$result['changed'];
    }

    /** Report whether the requested transition affected the selected service. */
    public function reject_service_request(string $service_id): bool
    {
        $result = $this->database->fetch_procedure_row('procedure_reject_service_request', $service_id);
        return (bool)$result['changed'];
    }

    /** Report whether the requested transition affected the selected service. */
    public function disable_service(string $service_id): bool
    {
        $result = $this->database->fetch_procedure_row('procedure_disable_service', $service_id);
        return (bool)$result['changed'];
    }

    /** Report whether the requested transition affected the selected service. */
    public function set_service_allowed_networks(string $service_id, string $networks): bool
    {
        $result = $this->database->fetch_procedure_row('procedure_set_service_allowed_networks', $service_id, $networks);
        return (bool)$result['changed'];
    }
}
