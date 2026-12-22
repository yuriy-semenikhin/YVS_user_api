# Request flow

See the [source directory guide](../src/README.md). [Controllers](../src/Controllers/) dispatch requests to [services](../src/Services/). [Models](../src/Models/) own procedure names and argument order.

The [front controller](../public/index.php) opens the configured runtime connection and passes it to the models for each request.
[DB_class](../src/Database/DB_class.php) prepares and executes stored procedure calls. A single-row reader wraps that same call.

For the ordered calls, failure paths and writes, start with the [API map](../maps/api.md)
or [form map](../maps/operations.md#forms). Each public model method uses the
same name as its stored procedure without the `procedure_` prefix.
The [integration test](../tests/integration/run.php) compares model parameters
with installed procedure parameters in order.

| Task | PHP entry point | Database definitions |
|---|---|---|
| Route JSON requests | [ApiRouter](../src/Controllers/ApiRouter.php) | [API procedures](../database/api_procedures.sql) |
| Authenticate services and rotate tokens | [ServiceAuthentication](../src/Services/ServiceAuthentication.php) | API |
| Register users | [UserRegistration](../src/Services/UserRegistration.php) | API |
| Verify passwords | [UserLogin](../src/Services/UserLogin.php) | API |
| Create, refresh or count sessions | [UserSessions](../src/Services/UserSessions.php) | API |
| Handle registration | [ServiceRegistration](../src/Services/ServiceRegistration.php) | API |
| Send recovery links | [RecoveryEmail](../src/Helpers/RecoveryEmail.php) | None |
| Recover service access | [ServiceTokenRecovery](../src/Services/ServiceTokenRecovery.php) | API |
| Authenticate administrators | [AdministratorSession](../src/Services/AdministratorSession.php) | [Admin procedures](../database/admin_procedures.sql) |
| Change service state or access | [ServiceAdministration](../src/Services/ServiceAdministration.php) | Admin |
| Limit requests | [RequestRateLimiter](../src/Security/RequestRateLimiter.php) | [Shared procedures](../database/shared_procedures.sql) |

Use descriptive snake_case names for methods and parameters. Each procedure has one operation, named with procedure_ and a verb. The installer grants the single runtime account execution on the model procedures. Keep administrative operations in the admin file.

[FormSession](../src/Security/FormSession.php) owns form cookies and CSRF validation. [ServiceFormController](../src/Controllers/ServiceFormController.php) handles submissions and redirects. [ServicePage](../src/Http/ServicePage.php) renders prepared values. [Password verification](passwords.md) stays inside MySQL.

## Where to change a rule

| When this changes | Change it here | Reason |
| --- | --- | --- |
| Request format, input shape, HTTP status or presentation | HTTP handler or view | A transport change should leave the workflow intact. |
| Business decisions and the order of steps | Application or domain class | A workflow can coordinate several operations without embedding SQL. |
| Stored procedure selection and argument order | [Models](../src/Models/) | Services request named operations without constructing SQL. |
| Connection, parameter binding and result handling | Database helper | Every caller should use the same safe way to execute a call. |
| Which records an operation can read or change, and under what conditions | Stored procedure and schema constraints | Enforce data integrity where the data is read or written, across all callers. |
| Timing and request limits | [Policy settings](policy.md) | The DBA can adjust a value once while stored credential deadlines remain enforceable. |
