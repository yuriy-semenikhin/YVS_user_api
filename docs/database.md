# Current database design

The CLI [installer](../bin/setup.php) reads [tables](../database/schema.sql) and [API](../database/api_procedures.sql), [admin](../database/admin_procedures.sql) and [shared](../database/shared_procedures.sql) procedures, splitting statements at double dollar signs. Do not import the earlier 001 draft. The files under docs/database/ describe that historical design.

MySQL 8.4 InnoDB handles ordinary statement locking. There are no explicit transactions or manual record locks. Conditional single-row updates handle rotation, approval and one-time recovery. Services hold sealed replacement material, token digests, network rules and recovery state. Users and sessions use service-scoped composite keys. Sessions hold SHA-256 digests of random secrets. The attempts table stores hashed throttle keys. Administrators have independent password hashes.

For database name yvsapi the installer creates yvsapi_owner (locked definer with schema DML and EXECUTE), yvsapi_api and yvsapi_admin. The latter accounts receive individual routine grants only. Both can record rate-limit attempts. Each account can otherwise execute only its own group of procedures. Installer privileges never belong in the web configuration.

Setup also installs [private procedures](../database/private_procedures.sql) and [session policy functions](../database/session_policy.sql). Read [password prerequisites](passwords.md) first.
