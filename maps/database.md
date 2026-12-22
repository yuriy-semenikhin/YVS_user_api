# Database calls

[bin/setup.php](../bin/setup.php) validates settings, checks for an empty
database, creates one runtime MySQL account for all PHP routes, then loads
[schema.sql](../database/schema.sql), [policy defaults and validation](../database/policy_settings.sql), [password functions](../database/password_policy.sql)
and [session functions](../database/session_policy.sql).
`install_procedure_group` grants that account execution on each API, admin and shared procedure. Setup calls
[procedure_create_first_administrator](../database/private_procedures.sql),
drops that bootstrap procedure, saves the private runtime configuration and removes the installation credentials file.
A failure can leave partial setup. See [installation](../README.md).

[Upgrade](../bin/upgrade.php) backfills stored deadlines and reinstalls runtime procedures. See [settings and migration](../docs/policy.md).

## Runtime

Each [model](../src/Models/) method calls the procedure named `procedure_`
plus the method name. Its arguments correspond in order to `var_` plus each
parameter name. [DB_class::fetch_procedure_row](../src/Database/DB_class.php)
reads one row via `call_stored_procedure`, which binds inputs and drains results.
The list operation reads all rows. Unexpected SQL errors reach [index.php](../public/index.php)
as exceptions and return a generic error.

- [API procedures](../database/api_procedures.sql) handle [services](services.md),
  [users](authentication.md) and [sessions](sessions.md).
- [Admin procedures](../database/admin_procedures.sql) handle [administration](operations.md#administration).
- [Private procedures](../database/private_procedures.sql) derive new password
  records for setup and registration. The runtime account has no direct grant on them.

## Attempts

[RequestRateLimiter::enforce_attempt_limit](../src/Security/RequestRateLimiter.php)
→ [RateLimitModel::record_rate_limit_attempt](../src/Models/RateLimitModel.php)
→ [procedure_record_rate_limit_attempt](../database/shared_procedures.sql).
Browser forms and API requests use the same procedure to record a scoped client attempt. The procedure reads the window and attempt limit, removes up to 20 stale
buckets and increments or resets the current bucket. A denied attempt returns 429.

[Schema and grants](../docs/database.md) · [Verification](../tests/README.md)
