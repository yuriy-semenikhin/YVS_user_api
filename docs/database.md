# Current database design

The CLI [installer](../bin/setup.php) reads [tables](../database/schema.sql) and [API](../database/api_procedures.sql), [admin](../database/admin_procedures.sql) and [shared](../database/shared_procedures.sql) procedures, splitting statements at double dollar signs. Do not import the earlier 001 draft. The files under docs/database/ describe that historical design.

MySQL 8.4 InnoDB handles ordinary statement locking. There are no explicit transactions or manual record locks. Conditional single-row updates handle rotation, approval and one-time recovery. Services hold sealed replacement material, token digests, network rules and recovery state. Users and sessions use service-scoped composite keys. Sessions hold SHA-256 digests of random secrets. The attempts table stores hashed throttle keys. Administrators have independent password hashes.

For database name `yvsapi`, setup connects as the existing database administrator. MySQL uses that account as the definer for every function and procedure. Setup removes the file containing its credentials after saving the runtime configuration. All PHP routes connect as `yvsapi_api`. Its only privileges are individual `EXECUTE` grants on procedures called by the PHP models. The administrator signs in to the application with a login stored in the `administrators` table.

Earlier installations may still use the locked `yvsapi_owner` account. Check routine definers before retiring that account. Moving an existing installation requires recreating its routines under the database administrator and restoring the per-procedure grants before retiring the old definer.

Setup also installs [private procedures](../database/private_procedures.sql) and [session policy functions](../database/session_policy.sql). Read [password prerequisites](passwords.md) first.

See [policy settings and upgrade instructions](policy.md) for the current schema.

## Upgrading from two runtime logins

For an installation with the current schema and separate `api` and `admin` entries in `config/local.php`, reuse the existing `_api` login and password. Substitute your database name and MySQL account host in the examples.

1. Pause requests and back up the private configuration. As the database administrator, run `SHOW GRANTS FOR 'yvsapi_admin'@'localhost'`. For each individual `GRANT EXECUTE ON PROCEDURE` in the application schema, repeat the grant with `TO 'yvsapi_api'@'localhost'`. The shared rate-limit grant is safe to repeat.
2. Deploy the new PHP with a private `config/local.php` in which the existing `api` connection array is named `connection`. Remove the `admin` entry. Preserve the existing key value as `encryption_key`, the origin and file permissions. Apply the [policy upgrade](policy.md) before serving requests.
3. Check the per-procedure grants with `SHOW GRANTS FOR 'yvsapi_api'@'localhost'`. Verify administrator login and an authenticated API request. Once both work, remove the obsolete runtime login with `DROP USER 'yvsapi_admin'@'localhost'` and resume traffic. The existing installation administrator remains the routine definer.

## Identifier changes

The active schema uses `services.service_id`, `users.user_id` and the same
column names in foreign keys. A model parameter such as `$user_id` binds to
`var_user_id` in its procedure. A user remains identified by both
`service_id` and `user_id`. Service fields are `service_name`, `service_state`,
`recovery_email` and `allowed_networks`. Administrator accounts use
`administrator_login`. The [original task](../technical_task.md) uses earlier
field labels. The [JSON contract](api.md) remains unchanged.

## Moving data from the previous five-table schema

Only use this example for the five-table InnoDB schema from commit
`acf2e70` on the same server. It does not apply to the historical four-table
draft. Plan a maintenance window, pause writes and take verified private
backups of the old database and configuration. Practice on a copy first.

1. Install the new version into a **different, empty database** with its own
   runtime account and configuration. Keep it offline. Choose an existing administrator
   login for bootstrap. Check that the source has that login and that the new
   database contains only the bootstrap account.
2. As the database administrator, substitute the two schema names below.
   Stop on any error. The update replaces the bootstrap password record
   with the matching original. The remaining insert copies other administrators.
   Keep each runtime grant within its application database.

```sql
INSERT INTO newapi.services
    (service_id, service_name, recovery_email, password_salt, password_hash,
     service_state, allowed_networks, current_token_hash, previous_token_hash, previous_token_expires_at,
     encrypted_service_token, token_issued_at, generation, recovery_code_hash, recovery_expires_at)
SELECT id, name, email, password_salt, password_hash, state, networks,
       current_token_hash, previous_token_hash,
       IF(previous_token_hash IS NULL, NULL, token_issued_at + INTERVAL 10 SECOND), encrypted_service_token,
       token_issued_at, generation, recovery_code_hash, recovery_expires_at
FROM oldapi.services;

INSERT INTO newapi.users
    (service_id, user_id, password_salt, password_hash, password_set_at, last_session_cleanup_at)
SELECT service_id, id, password_salt, password_hash, password_set_at, last_session_cleanup_at
FROM oldapi.users;

INSERT INTO newapi.sessions (service_id, user_id, session_hash, last_activity_at, expires_at)
SELECT service_id, user_id, session_hash, last_activity_at, last_activity_at + INTERVAL 15 DAY FROM oldapi.sessions;

INSERT INTO newapi.attempts (attempt_bucket_hash, window_started_at, attempt_count)
SELECT attempt_bucket_hash, window_started_at, attempt_count FROM oldapi.attempts;

UPDATE newapi.administrators AS target
JOIN oldapi.administrators AS source ON source.login = target.administrator_login
SET target.password_salt = source.password_salt, target.password_hash = source.password_hash;

INSERT INTO newapi.administrators (administrator_login, password_salt, password_hash)
SELECT source.login, source.password_salt, source.password_hash
FROM oldapi.administrators AS source
LEFT JOIN newapi.administrators AS target ON source.login = target.administrator_login
WHERE target.administrator_login IS NULL;
```

3. Carry over the old private `key` value as `encryption_key` for sealed tokens. Keep the new
   runtime connection and grants. Preserve the original service AUTO_INCREMENT
   counter if it exceeds the new one. Compare all table counts, identifiers and
   credential records privately. Check authentication and session ownership
   before switching traffic. Reload browser forms and sign back into admin.
4. Switch code and configuration together. Until writes resume, rollback means
   pointing back to the untouched old deployment. After new writes, reconcile
   data before rolling back. Never rerun the copy against a partial target.
