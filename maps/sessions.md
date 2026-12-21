# Sessions and cleanup

Responsibilities and rules: [focused design](../docs/sessions.md).
Interfaces: check/refresh, authentication_required and per-user count.
Dependencies: service/user ownership and MySQLi persistence.

[API](../src/Controllers/ApiRouter.php) · [Forms](../src/Controllers/ServiceFormController.php) · [Procedures](../database/api_procedures.sql)

[Shared expiry and advisory rules](../database/session_policy.sql) · [Session operations](../src/Services/UserSessions.php)
