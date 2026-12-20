<?php
declare(strict_types=1);

final class UserSessions
{
    public function __construct(private DB_class $database) {}

    /** Let MySQL enforce the per-user cleanup interval after successful authentication. */
    public function delete_expired_sessions_if_due(string $service_id, string $user_id): void
    {
        $this->database->call_stored_procedure('procedure_delete_expired_user_sessions_if_due', $service_id, $user_id);
    }

    /** Return the new session secret once. Only its digest goes to storage. */
    public function create_user_session(string $service_id, string $user_id, bool $password_change_suggested): array
    {
        $session_id = RandomToken::generate();
        $session = $this->database->fetch_procedure_row(
            'procedure_add_new_user_session', $service_id, $user_id, hash('sha256', $session_id)
        );
        return [
            'status' => 'ok',
            'session_id' => $session_id,
            'expires_at' => $session['expires_at'],
            'password_change_suggested' => $password_change_suggested,
        ];
    }

    /** Extend a matching live session. An empty result requires a fresh login. */
    public function refresh_active_session(string $service_id, string $user_id, mixed $session_id): array
    {
        if (!is_string($session_id) || !preg_match('/^[a-f0-9]{64}$/D', $session_id)) {
            throw new Problem('authentication_required', 401);
        }
        $session = $this->database->fetch_procedure_row(
            'procedure_refresh_active_user_session', $service_id, $user_id, hash('sha256', $session_id)
        );
        if (!$session) {
            throw new Problem('authentication_required', 401);
        }
        $this->delete_expired_sessions_if_due($service_id, $user_id);
        return [
            'status' => 'ok',
            'expires_at' => $session['expires_at'],
            'password_change_suggested' => (bool)$session['password_change_suggested'],
        ];
    }

    /** Return database JSON unchanged. Even overdue cleanup must leave this read alone. */
    public function count_active_sessions(string $service_id, string $user_id): string
    {
        $count = $this->database->fetch_procedure_row('procedure_count_active_user_sessions', $service_id, $user_id);
        return $count['payload'] ?? throw new Problem('user_not_found', 404);
    }
}
