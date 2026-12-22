# YVS User API

[Controllers](src/Controllers/) · [Business logic](src/Services/) · [Database models](src/Models/)

See [PHP classes and procedure groups](docs/architecture.md) for the responsibility map.

Service-scoped registration, password login and sliding sessions. PHP 8.6.1 and MySQL Community 8.4.13 were used for verification. Composer installs [password routines](docs/passwords.md) on stock MySQL 8.4. No server extensions are required. See [operational settings and the upgrade from c05a3a3](docs/policy.md). The historical draft schema has no direct upgrade.

If you use the current schema and your configuration has separate `api` and `admin` database connections, follow the [single-account upgrade](docs/database.md#upgrading-from-two-runtime-logins). For the older five-table schema, use the [data transfer guide](docs/database.md#moving-data-from-the-previous-five-table-schema).

## Run tests first

With native PHP and a disposable MySQL instance, run the two scripts directly.
The application has no Composer library dependencies. Use a private test socket
and credentials as described below.

```sh
php tests/unit/run.php
YVS_TEST_SOCKET=/path/to/disposable/mysql.sock php tests/integration/run.php
```

These scripts also run through the Composer commands below. PHP 8.5.14 with
MySQLi, Sodium and sessions and MySQL 8.4.13 passed the native checks.

### Optional container tests

With Docker Engine and Compose v2 on Linux or Docker Desktop, run this from the extracted project directory.

```sh
sh tests/run.sh
```

The script builds PHP with MySQLi and Composer, starts an isolated MySQL 8.4 instance with a temporary data directory, runs both suites and removes the test containers and socket volume. No host ports, deployment passwords or real email are used. Allow several GB of free Docker storage.

### Composer tests

Use PHP CLI with Composer and a **disposable local MySQL instance**.

```sh
composer install
composer test
YVS_TEST_SOCKET=/var/run/mysqld/mysqld.sock YVS_TEST_USER=root composer test-integration
```

Set YVS_TEST_PASSWORD through your secret manager if needed. The integration suite needs permission to create and drop a random database and one temporary runtime account, and to read account names and hosts from `mysql.user`. It uses a loopback PHP test server, a temporary mailbox and a private copy of the source. Never point it at production. See [test details](tests/README.md).

## Install on your server

1. Use PHP CLI and web PHP with MySQLi (mysqlnd), Sodium, sessions and working mail delivery. Composer 2 and MySQL 8.4 are the target. PHP 8.3+ is allowed by Composer, with 8.6.1 tested. Use an empty, dedicated database and a trusted local Unix socket. For example, as the database administrator run `CREATE DATABASE yvsapi CHARACTER SET utf8mb4;`.
2. Run the following as the deployment user. Keep configuration outside the web root.
   ```sh
   composer install --no-dev
   umask 077
   cp -n config/install.example.php config/install.php
   ```
3. Edit `config/install.php` privately. Enter database setup credentials, database name (2–22 lowercase letters or digits, starting with a letter), socket path if needed, canonical HTTPS origin without a trailing slash, admin login and a unique password of at least 12 bytes. Use an existing MySQL administrator that can create the runtime account, tables, triggers and routines, bootstrap the administrator login and grant execution on individual procedures. MySQL records this account as the definer, so keep it available after setup. See [database setup](docs/database.md).
4. Run `composer setup` or its direct equivalent `php bin/setup.php` once. The installer creates one MySQL account named `<database_name>_api`. Every PHP route uses this account. Its only privileges are `EXECUTE` grants on individual application procedures. Setup also creates the first application administrator for signing in to `/admin`. It writes generated application secrets to `config/local.php` with private permissions. Setup removes `config/install.php` after saving the runtime configuration. Protect and back up `config/local.php`. If removal fails after setup, remove the installation file manually before serving requests. The web application refuses to start while that file exists. Make only local.php readable by the PHP worker using appropriate owner or group permissions. Keep the application tree read-only for that worker.
5. Serve **only public/** at the HTTPS origin. Forward every route to index.php, preserve Authorization and set HTTPS=on from the trusted TLS endpoint. Apache rewrite rules are included. Configure trusted proxy IP handling at the server if applicable. Set production PHP display_errors off, zend.exception_ignore_args on and protect logs. Do not log bodies, cookies or authorization headers.
6. Visit / to request access, then /admin to approve. Verify the contact with the company before approval. Save the ID and one-time token display securely in the calling backend. Test delivery at /recover with a controlled mailbox before going live.

Installation is intentionally one-shot. MySQL DDL is not atomic. After an interrupted setup, inspect the dedicated schema and generated account with the DBA before retrying. Never drop an existing service database or overwrite its key to retry.

## Developer references

- [HTTP requests and responses](docs/api.md)
- [Approval, IP restrictions and recovery](docs/services.md)
- [Project map](PROJECT_MAP.md) and [technical task](technical_task.md)
- [Security boundaries](docs/security.md)
