# Service lifecycle

See [policy](../docs/services.md). Each model uses [DB_class](../src/Database/DB_class.php)
to call the [API procedures](../database/api_procedures.sql) below.

## API access

[ApiRouter::dispatch_api_request](../src/Controllers/ApiRouter.php) →
[ServiceAuthentication::authenticate_and_rotate_if_due](../src/Services/ServiceAuthentication.php)
→ [ServiceAccessModel::get_service_token_access](../src/Models/ServiceAccessModel.php)
→ `procedure_get_service_token_access`. Malformed or invalid credentials,
inactive services and [network denials](../src/Security/NetworkAllowlist.php) return 401.

Forms and API authentication share [ServiceId::is_valid_service_id](../src/Helpers/ServiceId.php). [ServiceToken::issue_service_token](../src/Security/ServiceToken.php) generates credentials.

For a due rotation, `rotate_service_token` in the service and model calls
`procedure_rotate_service_token` with the expected generation. Only one
caller changes the token. A losing caller retries the access read once.
[ServiceToken::decrypt](../src/Security/ServiceToken.php) retrieves the winning
replacement during overlap. Unresolved contention returns 409. Resume [dispatch](api.md).

## Registration and recovery

[Form dispatch](operations.md#forms) calls `submit_public_form`. Each action
[records an attempt](database.md#attempts).

- `/` → [ServiceRegistration::submit_service_request](../src/Services/ServiceRegistration.php)
  → [ServiceRequestModel::add_new_service_request](../src/Models/ServiceRequestModel.php)
  → `procedure_add_new_service_request`. Invalid input returns 422. The procedure
  derives the password and inserts a pending service. The model returns false for a duplicate name and email pair. The service accepts it with the same notice. See [administrator actions](operations.md#administration).
- `/recover` → [ServiceTokenRecovery::request_confirmation](../src/Services/ServiceTokenRecovery.php)
  → [RecoveryModel](../src/Models/RecoveryModel.php) → `procedure_verify_recovery_password`.
  Only a match proceeds to `procedure_save_service_recovery_code`. Only a
  successful write triggers [RecoveryEmail::send_confirmation_link](../src/Helpers/RecoveryEmail.php).
  The email uses the deadline returned by the save. Invalid credentials receive the same notice. Mail failure returns 503.
- `/confirm` → `ServiceTokenRecovery::confirm_replacement` → `RecoveryModel`
  → `procedure_redeem_service_recovery_code`. The update consumes the code
  and replaces both prior credentials. Invalid or reused codes return 400.
  Success returns a one-time token notice.
