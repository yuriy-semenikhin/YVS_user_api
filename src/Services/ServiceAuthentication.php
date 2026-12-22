<?php
declare(strict_types=1);

final class ServiceAuthentication
{
    public ?string $new_token = null;

    public function __construct(private ServiceAccessModel $model, private string $encryption_key) {}

    /** Authorize the caller and retain any replacement for both success and error responses. */
    public function authenticate_and_rotate_if_due(
        string $service_id,
        string $authorization,
        string $client_address
    ): string {
        if (!ServiceId::is_valid_service_id($service_id)
            || !preg_match('/^Bearer ([a-f0-9]{64})$/D', $authorization, $bearer)) {
            throw new Problem('invalid_service_token', 401);
        }
        $presented_token_hash = hash('sha256', $bearer[1]);
        // If another caller rotated first, return its token. A second rotation would invalidate the first response.
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $access = $this->model->get_service_token_access($service_id, $presented_token_hash);
            if (!$access || !NetworkAllowlist::allows_client_address($access['allowed_networks'], $client_address)) {
                throw new Problem('invalid_service_token', 401);
            }
            if ($access['encrypted_service_token'] !== null) {
                $this->new_token = ServiceToken::decrypt($access['encrypted_service_token'], $this->encryption_key);
                return $service_id;
            }
            if (!$access['rotation_due'] || $this->rotate_service_token($service_id, $access['generation'], $presented_token_hash)) {
                return $service_id;
            }
        }
        throw new Problem('retry', 409);
    }

    /** Publish the candidate only if its generation won the conditional update. */
    private function rotate_service_token(
        string $service_id,
        int $expected_generation,
        string $presented_token_hash
    ): bool {
        [$service_token, $new_token_hash, $encrypted_service_token] = ServiceToken::issue_service_token($this->encryption_key);
        $rotation = $this->model->rotate_service_token(
            $service_id, $expected_generation, $presented_token_hash, $new_token_hash, $encrypted_service_token
        );
        if ($rotation['changed']) {
            $this->new_token = $service_token;
            return true;
        }
        return false;
    }
}
