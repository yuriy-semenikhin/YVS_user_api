<?php
declare(strict_types=1);

final class ApiRequest
{
    private function __construct(private array $body) {}

    public static function read_json_body(): self
    {
        $media_type = explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0];
        if (strtolower(trim($media_type)) !== 'application/json') {
            throw new Problem('json_required', 415);
        }
        $json = file_get_contents('php://input', false, null, 0, 8193);
        $body = json_decode($json, true, 8);
        if (strlen($json) > 8192 || !is_array($body)) {
            throw new Problem('invalid_request', 400);
        }
        return new self($body);
    }

    /** Return the JSON password unchanged. Reject empty, oversized or non-string values with 400. */
    public function read_password(): string
    {
        $password = $this->body['password'] ?? null;
        if (!is_string($password) || strlen($password) > 1024 || $password === '') {
            throw new Problem('invalid_request', 400);
        }
        return $password;
    }

    /** Return a valid JSON user ID or use the caller’s authentication failure status with HTTP 401. */
    public function read_user_id(string $failure_status): string
    {
        $user_id = $this->body['user_id'] ?? '';
        if (!is_string($user_id) || !preg_match('/^[a-f0-9]{32}$/D', $user_id)) {
            throw new Problem($failure_status, 401);
        }
        return $user_id;
    }

    /** Reject malformed credentials before the service hashes the session ID. */
    public function session_id(): string
    {
        $session_id = $this->body['session_id'] ?? null;
        if (!is_string($session_id) || !preg_match('/^[a-f0-9]{64}$/D', $session_id)) {
            throw new Problem('authentication_required', 401);
        }
        return $session_id;
    }
}
