# Passwords on stock MySQL 8.4

Run `composer setup` against an empty application database. The installer creates ordinary stored routines in that schema. No server plugin, native library, compiler or separate registration step is required. The installer still needs permission to create the routines and the runtime account and grant procedure execution as described in the [setup guide](../README.md).

## What the database does

The [private creation procedure](../database/private_procedures.sql) mixes the UTC creation timestamp with 32 random bytes to produce a fresh salt. The [SQL function](../database/password_policy.sql) implements PBKDF2-HMAC-SHA256 with 600,000 iterations and a 32-byte result using MySQL SHA2 and binary operations. Login, recovery and administrator procedures use that same function. The runtime account has no direct grant on this function. Password verification returns a result without exposing salts or hashes.

The integration suite compares the SQL result with PHP's independent PBKDF2 implementation using short and long binary passwords. This checks compatibility, not resistance to side channels. Preserve the parameters for existing accounts. Changing them requires a migration plan.

## Before deployment

The SQL loop occupies a database worker for each password check. Measure login latency and concurrent load on the target server before accepting traffic. Limit requests before they reach MySQL. Keep credentials on a trusted local socket and disable SQL argument capture in logs and tracing. Use row-based replication.

This installer is for a fresh database. It does not upgrade an existing installation.
