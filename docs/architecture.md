# Request flow

The [front controller](../public/index.php) selects credentials and connects the handlers.
[DB_class](../src/DB_class.php) prepares and executes stored procedure calls. A single-row reader wraps that same call.

| Task | PHP entry point | Database definitions |
|---|---|---|
| Route JSON requests | [ApiRouter](../src/ApiRouter.php) | [API procedures](../database/api_procedures.sql) |
| Authenticate services and rotate tokens | [ServiceAuthentication](../src/ServiceAuthentication.php) | API |
| Register users | [UserRegistration](../src/UserRegistration.php) | API |
| Verify passwords | [UserLogin](../src/UserLogin.php) | API |
| Create, refresh or count sessions | [UserSessions](../src/UserSessions.php) | API |
| Handle registration | [ServiceRegistration](../src/ServiceRegistration.php) | API |
| Send recovery links | [RecoveryEmail](../src/RecoveryEmail.php) | None |
| Recover service access | [ServiceTokenRecovery](../src/ServiceTokenRecovery.php) | API |
| Authenticate administrators | [AdministratorSession](../src/AdministratorSession.php) | [Admin procedures](../database/admin_procedures.sql) |
| Change service state or access | [ServiceAdministration](../src/ServiceAdministration.php) | Admin |
| Limit requests | [RequestRateLimiter](../src/RequestRateLimiter.php) | [Shared procedures](../database/shared_procedures.sql) |

Use descriptive snake_case names for methods and parameters. Each procedure has one operation, named with procedure_ and a verb. The installer grants access by SQL file. Keep administrative operations in the admin file.

[FormSession](../src/FormSession.php) owns form cookies and CSRF validation. [ServiceFormController](../src/ServiceFormController.php) handles submissions and redirects. [ServicePage](../src/ServicePage.php) renders prepared values. [Password verification](passwords.md) stays inside MySQL.
