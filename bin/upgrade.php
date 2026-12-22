<?php
declare(strict_types=1);

require_once __DIR__.'/setup.php';

/**
 * Upgrade a paused c05a3a3 database using its original installer connection.
 * Preserve old deadlines before replacing functions. DDL commits immediately,
 * so restore the backup on failure instead of retrying a partial upgrade.
 */
function upgrade_policy_settings(array $connection, string $account_host): void
{
    $database_name = $connection[3];
    if (!preg_match('/^[a-z][a-z0-9]{1,21}$/D', $database_name)
        || !preg_match('/^[a-zA-Z0-9.:-]+$/D', $account_host)) {
        throw new RuntimeException('Invalid database or account host');
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $database = new mysqli(...$connection);
    $database->set_charset('utf8mb4');
    $runtime_account = "'{$database_name}_api'@'$account_host'";
    $database->query("SHOW GRANTS FOR $runtime_account");
    $database->query('SELECT session_expires_at(last_activity_at) FROM sessions LIMIT 1');
    foreach (installation_statements('policy_settings') as $statement) {
        $database->query($statement);
    }
    $database->query('ALTER TABLE sessions ADD expires_at DATETIME(6)');
    $database->query('UPDATE sessions SET expires_at = session_expires_at(last_activity_at)');
    $database->query('ALTER TABLE sessions MODIFY expires_at DATETIME(6) NOT NULL,
        ADD INDEX sessions_by_expiry (service_id,user_id,expires_at), DROP INDEX service_id');
    $database->query('ALTER TABLE services ADD previous_token_expires_at DATETIME(6) AFTER previous_token_hash');
    // The old release always allowed ten seconds, regardless of future settings.
    $database->query('UPDATE services SET previous_token_expires_at = token_issued_at + INTERVAL 10 SECOND
        WHERE previous_token_hash IS NOT NULL');

    $database->query('DROP FUNCTION session_expires_at');
    $database->query('DROP FUNCTION password_change_due');
    foreach (installation_statements('session_policy') as $statement) {
        $database->query($statement);
    }
    foreach (['admin', 'api', 'shared'] as $group) {
        install_procedure_group($database, $database_name, $group, $runtime_account, true);
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    $settings = require __DIR__.'/../config/install.php';
    upgrade_policy_settings($settings['connection'], $settings['account_host']);
    echo "Database upgraded. Rename the configuration key and remove config/install.php before serving requests.\n";
}
