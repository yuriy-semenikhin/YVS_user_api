# Request flow

See the [source directory guide](../src/README.md). [Controllers](../src/Controllers/) dispatch requests to [services](../src/Services/). [Models](../src/Models/) own procedure names and argument order.

The [front controller](../public/index.php) selects credentials and connects the handlers.
[DB_class](../src/Database/DB_class.php) prepares and executes stored procedure calls. A single-row reader wraps that same call.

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

Use descriptive snake_case names for methods and parameters. Each procedure has one operation, named with procedure_ and a verb. The installer grants access by SQL file. Keep administrative operations in the admin file.

[FormSession](../src/Security/FormSession.php) owns form cookies and CSRF validation. [ServiceFormController](../src/Controllers/ServiceFormController.php) handles submissions and redirects. [ServicePage](../src/Http/ServicePage.php) renders prepared values. [Password verification](passwords.md) stays inside MySQL.
