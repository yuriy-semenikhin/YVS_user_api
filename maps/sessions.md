# User sessions

[API dispatch](api.md) → [UserSessions](../src/Services/UserSessions.php)
→ [SessionModel](../src/Models/SessionModel.php) → [DB_class](../src/Database/DB_class.php)
→ [API procedures](../database/api_procedures.sql). The service and model
share the method names below. SQL checks both `service_id` and `user_id`.
See [timing rules](../docs/sessions.md) and [session_expires_at](../database/session_policy.sql).

## Login

After [UserLogin::authenticate_user](../src/Services/UserLogin.php) succeeds,
run cleanup, then `add_new_user_session`. [RandomToken::generate](../src/Security/RandomToken.php)
creates `session_id`. Only `session_hash` reaches `procedure_add_new_user_session`,
which inserts the session and returns expiry. PHP returns the secret once.

## Refresh

[ApiRequest](../src/Http/ApiRequest.php) validates both IDs.
`refresh_active_user_session` calls `procedure_refresh_active_user_session`
with the session digest. The conditional update advances activity only for
a matching live session. Malformed, expired or mismatched credentials return
401. On success run cleanup and return expiry and password advice.

## Cleanup

`delete_expired_user_sessions_if_due` calls `procedure_delete_expired_user_sessions_if_due`.
When due it deletes expired rows for that service and user, then records
`last_session_cleanup_at`. Database errors propagate to the [HTTP handler](api.md).

## Count

`count_active_user_sessions` calls `procedure_count_active_user_sessions`.
A missing user returns 404. A known user gets a count including zero.
This operation never refreshes activity or invokes cleanup.
