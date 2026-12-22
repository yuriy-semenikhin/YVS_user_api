# Operational settings

The database administrator changes [policy_settings](../database/policy_settings.sql)
in the application database. The runtime account has only per-procedure
execution grants. It cannot read or edit the table directly.

| Setting | Default | Unit and use |
| --- | ---: | --- |
| `token_rotation_interval_seconds` | 10800 | Seconds from issue until rotation is due on the next authenticated call |
| `token_overlap_seconds` | 10 | Seconds the previous token can retrieve the replacement |
| `recovery_link_lifetime_minutes` | 15 | Minutes from saving a recovery code until expiry |
| `session_lifetime_days` | 15 | Days from login or the last successful refresh |
| `session_cleanup_interval_hours` | 24 | Hours between cleanup runs per user and service |
| `password_change_advice_months` | 6 | Calendar months before suggesting a password change |
| `rate_limit_window_seconds` | 300 | Seconds per attempt window, starting at its first request |
| `password_attempt_limit` | 60 | Registration and login attempts per service and client IP per window |
| `admin_attempt_limit` | 10 | Administrator login attempts per IP per window |
| `registration_attempt_limit` | 10 | Service requests per IP per window |
| `recovery_attempt_limit` | 5 | Recovery requests per IP per window |
| `confirm_attempt_limit` | 15 | Confirmation attempts per IP per window |
| `administrator_idle_timeout_seconds` | 1800 | Seconds from administrator login or the last active admin request |

## Change a setting

Record the current value for rollback. Substitute the exact name from the
table and a positive integer in its unit. Check that the row exists and
verify the saved value after the update.

```sql
SELECT * FROM policy_settings ORDER BY setting_name;
UPDATE policy_settings SET setting_value = 7 WHERE setting_name = 'session_lifetime_days';
SELECT setting_value FROM policy_settings WHERE setting_name = 'session_lifetime_days';
```

Keep overlap strictly shorter than rotation. Change one value at a time,
shortening overlap first if necessary. A missing required setting fails the
operation. Restore a deleted row with its recorded name and value.

Rotation eligibility, cleanup, password advice and throttling use the policy
at the next check. Sessions keep their stored deadlines until a successful
refresh. Administrator requests renew only a live administrator session.
Overlap and recovery deadlines are fixed at issue. A longer lifetime cannot
revive expired credentials. Recovery email shows the saved UTC deadline.

## Upgrade from c05a3a3

1. Pause requests. Back up the database, grants and private configuration.
   Rehearse on a copy. Use the original setup account with permission to
   alter tables, create triggers and routines, and grant procedure execution.
2. Deploy the new files offline. Create a private `config/install.php` using
   only the `connection` and `account_host` entries from the
   [example](../config/install.example.php). Supply the existing database,
   setup credentials and original runtime account host.
3. Run `php bin/upgrade.php` once. The [upgrade](../bin/upgrade.php) preserves
   the original session and previous-token deadlines, seeds settings, replaces
   affected routines and restores grants. MySQL commits schema changes immediately.
   On failure keep traffic paused and restore the backup before retrying.
4. In `config/local.php` rename `key` to `encryption_key`. Preserve its exact
   value, permissions, origin and connection. Generating another key would
   prevent decryption of pending replacements. Remove `config/install.php`.
5. Check grants, a live session and administrator login before resuming
   requests. Reload open forms for `csrf_token` and sign in again. Fresh
   setup files use `administrator_login` and `administrator_password` in
   place of `admin` and `admin_password`.
