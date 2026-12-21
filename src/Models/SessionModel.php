<?php
declare(strict_types=1);

final class SessionModel
{
    public function __construct(private DB_class $database) {}

    /** Apply the per-user deletion interval held in MySQL. */
    public function delete_expired_user_sessions_if_due(string $service_id, string $user_id): void
    {
        $this->database->call_stored_procedure('procedure_delete_expired_user_sessions_if_due', $service_id, $user_id);
    }

    /** Store only the session digest and return its initial UTC expiry. */
    public function add_new_user_session(string $service_id, string $user_id, string $session_hash): array
    {
        return $this->database->fetch_procedure_row(
            'procedure_add_new_user_session', $service_id, $user_id, $session_hash
        );
    }

    /** Return expiry and password advice only when the session is live and owned by this user. */
    public function refresh_active_user_session(
        string $service_id,
        string $user_id,
        string $session_hash
    ): array {
        return $this->database->fetch_procedure_row(
            'procedure_refresh_active_user_session', $service_id, $user_id, $session_hash
        );
    }

    /** Return count JSON for a known user. An empty result distinguishes missing users from zero sessions. */
    public function count_active_user_sessions(string $service_id, string $user_id): array
    {
        return $this->database->fetch_procedure_row(
            'procedure_count_active_user_sessions', $service_id, $user_id
        );
    }
}
