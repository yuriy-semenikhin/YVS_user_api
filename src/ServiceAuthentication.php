<?php
declare(strict_types=1);

final class ServiceAuthentication
{
    public ?string $replacement_token = null;

    public function __construct(private DB_class $database, private string $encryption_key) {}

    /** Authorize the caller and retain any replacement for both success and error responses. */
    public function authenticate_and_rotate_if_due(string $service_id, string $authorization, string $client_address): string
    {
        if (!preg_match('/^[1-9][0-9]{0,17}$/D', $service_id)
            || !preg_match('/^Bearer ([a-f0-9]{64})$/D', $authorization, $bearer)) {
            throw new Problem('invalid_service_token', 401);
        }
        $token_hash = hash('sha256', $bearer[1]);
        // If another caller rotated first, read the winning replacement once.
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $access = $this->database->fetch_procedure_row('procedure_get_service_token_access', $service_id, $token_hash);
            if (!$access || !NetworkAllowlist::allows_client_address($access['networks'], $client_address)) {
                throw new Problem('invalid_service_token', 401);
            }
            if ($access['replacement'] !== null) {
                $this->replacement_token = ServiceToken::decrypt($access['replacement'], $this->encryption_key);
                return $service_id;
            }
            if (!$access['due'] || $this->rotate_service_token($service_id, $access['generation'], $token_hash)) {
                return $service_id;
            }
        }
        throw new Problem('retry', 409);
    }

    /** Publish the candidate only if its generation won the conditional update. */
    private function rotate_service_token(string $service_id, int $generation, string $presented_hash): bool
    {
        [$token, $token_hash, $encrypted_token] = ServiceToken::issue($this->encryption_key);
        $rotation = $this->database->fetch_procedure_row(
            'procedure_rotate_service_token', $service_id, $generation, $presented_hash, $token_hash, $encrypted_token
        );
        if ($rotation['changed']) {
            $this->replacement_token = $token;
            return true;
        }
        return false;
    }
}
