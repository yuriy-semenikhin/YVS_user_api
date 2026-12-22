# User authentication

Both operations follow [API dispatch](api.md). [UserModel](../src/Models/UserModel.php)
calls [DB_class](../src/Database/DB_class.php) then the [API procedures](../database/api_procedures.sql).
See [authentication policy](../docs/authentication.md).

## Registration

[UserRegistration::register_user](../src/Services/UserRegistration.php) checks
[PasswordPolicy::validate_new_password](../src/Security/PasswordPolicy.php)
(422), generates `user_id`, then calls `UserModel::add_new_user`.
`procedure_add_new_user` invokes [procedure_derive_new_password](../database/private_procedures.sql)
and inserts the service-scoped user. The router returns 201 without a session.

## Login

[UserLogin::authenticate_user_clean_up_expired_sessions_if_due_and_create_session](../src/Services/UserLogin.php) calls
`UserModel::verify_user_password` → `procedure_verify_user_password` →
[derive_password_digest](../database/password_policy.sql). A mismatch returns
401 before any session write. A match returns the password age advisory,
then the service requests [cleanup and session creation](sessions.md#login).
