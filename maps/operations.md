# Operations

[Install](../README.md) → [database setup](database.md) → [verification](../tests/README.md).
See [security boundaries](../docs/security.md).

## Forms

[Front controller](../public/index.php) →
[ServiceFormController::handle_request](../src/Controllers/ServiceFormController.php)
→ [FormSession::start](../src/Security/FormSession.php). Unknown routes return
404 and unsupported methods return 405. Every POST requires
`require_valid_submission` (403). [ServiceFormInput](../src/Http/ServiceFormInput.php)
uses `read_form_field`, `read_service_id` and `read_allowed_networks` to check fields and [allowed networks](../src/Security/NetworkAllowlist.php) (422).
Public submissions follow [registration and recovery](services.md#registration-and-recovery).

After processing, [ServicePage::render](../src/Http/ServicePage.php) loads
[page.php](../templates/page.php) with prepared values. Exceptions return
a plain status through the front controller.

## Administration

`/admin` → `handle_administrator_request` →
[AdministratorSession::refresh_if_active](../src/Services/AdministratorSession.php).
A live session renews its deadline using `AdministratorModel::get_administrator_idle_timeout` → `procedure_get_administrator_idle_timeout`. An expired action with valid CSRF redirects to /admin (303) without a login attempt.
Login records an [attempt](database.md#attempts), then `log_in` calls
[AdministratorModel::verify_administrator_password](../src/Models/AdministratorModel.php)
→ [DB_class](../src/Database/DB_class.php) → `procedure_verify_administrator_password`.
Failure returns 401. Success replaces the session ID and CSRF token.
`log_out` destroys the session before a 303 redirect.

Authenticated writes follow `change_service` →
[ServiceAdministration](../src/Services/ServiceAdministration.php) →
[ServiceAdministrationModel](../src/Models/ServiceAdministrationModel.php)
→ [DB_class](../src/Database/DB_class.php) → [admin SQL](../database/admin_procedures.sql).
The PHP method matches the procedure name after removing `procedure_`.

| Action | Procedure | Effect |
| --- | --- | --- |
| approve | `procedure_approve_service_request` | Activate a pending service and issue a token |
| reject | `procedure_reject_service_request` | Reject a pending service |
| disable | `procedure_disable_service` | Block access and revoke credentials |
| enable | `procedure_enable_service` | Reactivate with a fresh token |
| reset | `procedure_reset_service_token` | Replace an active service token |
| networks | `procedure_set_service_allowed_networks` | Store the validated allowlist |
| Display | `procedure_list_service_requests_and_accounts` | Read service details without secrets |

Unknown actions return 400. A failed transition returns 409. Only a successful
token write reaches `ServicePage::token_notice`.
