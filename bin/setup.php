<?php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';

function validate_installation_settings(array $settings, string $destination): void
{
    if (!preg_match('/^[a-z][a-z0-9]{1,21}$/D', $settings['connection'][3])
        || !preg_match('/^[a-zA-Z0-9.:-]+$/D', $settings['account_host'])
        || !preg_match('~^https://[a-zA-Z0-9.-]+(:[0-9]+)?$~D', $settings['origin'])
        || !preg_match('/^[a-zA-Z0-9._-]{1,80}$/D', $settings['admin'])
        || file_exists($destination)) {
        throw new RuntimeException('Invalid settings or existing configuration');
    }
}

function connect_to_empty_database(array $connection): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $database = new mysqli(...$connection);
    $database->set_charset('utf8mb4');
    if ($database->query('SHOW TABLES')->num_rows || $database->query(
        'SELECT 1 FROM information_schema.routines WHERE routine_schema=DATABASE()')->num_rows) {
        throw new RuntimeException('Expected an empty database');
    }
    return $database;
}

function create_procedure_owner(mysqli $database, string $database_name): string
{
    $owner = "'{$database_name}_owner'@'localhost'";
    $database->query("CREATE USER $owner ACCOUNT LOCK");
    $database->query("GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON `$database_name`.* TO $owner");
    return $owner;
}

function create_runtime_account(mysqli $database, array $connection, string $account_host, string $role): array
{
    [$host, , , $database_name, $port, $socket] = $connection;
    $username = $database_name.'_'.$role;
    $password = RandomToken::generate().'Az9!';
    $database->query("CREATE USER '$username'@'$account_host' IDENTIFIED BY '$password'");
    return [$host, $username, $password, $database_name, $port, $socket];
}

function installation_statements(string $filename): Generator
{
    $source = file_get_contents(__DIR__."/../database/$filename.sql");
    foreach (explode('$$', $source) as $statement) {
        if (trim($statement) !== '') {
            yield trim($statement);
        }
    }
}

function install_procedure_group(mysqli $database, string $database_name, string $owner, string $group, array $accounts): void
{
    foreach (installation_statements($group.'_procedures') as $statement) {
        if (!preg_match('/^CREATE PROCEDURE (procedure_[a-z_]+)\(/', $statement, $matches)) {
            throw new RuntimeException('Invalid procedure definition');
        }
        $procedure_name = $matches[1];
        $database->query(str_replace('CREATE PROCEDURE', "CREATE DEFINER=$owner PROCEDURE", $statement));
        foreach ($accounts as $account) {
            $database->query("GRANT EXECUTE ON PROCEDURE `$database_name`.$procedure_name TO $account");
        }
    }
}

function save_runtime_configuration(string $destination, array $configuration): void
{
    umask(0077);
    $handle = fopen($destination, 'xb');
    $contents = "<?php\nreturn ".var_export($configuration, true).";\n";
    if (!$handle || fwrite($handle, $contents) !== strlen($contents) || !fclose($handle)) {
        throw new RuntimeException('Cannot save configuration');
    }
}

function install(array $settings, string $destination): void
{
    validate_installation_settings($settings, $destination);
    PasswordPolicy::validate_new_password($settings['admin_password']);
    $database = connect_to_empty_database($settings['connection']);
    $database_name = $settings['connection'][3];
    $account_host = $settings['account_host'];
    $owner = create_procedure_owner($database, $database_name);
    $configuration = ['origin'=>$settings['origin'], 'key'=>RandomToken::generate()];
    foreach (['admin','api'] as $role) {
        $configuration[$role] = create_runtime_account($database, $settings['connection'], $account_host, $role);
        $accounts[$role] = "'{$database_name}_{$role}'@'$account_host'";
    }
    foreach (installation_statements('schema') as $statement) {
        $database->query($statement);
    }
    foreach ([...installation_statements("password_policy"), ...installation_statements("session_policy")] as $function) {
        $database->query(str_replace('CREATE FUNCTION', "CREATE DEFINER=$owner FUNCTION", $function));
    }
    // Only the definer and installer may call the password and bootstrap routines.
    install_procedure_group($database, $database_name, $owner, 'private', []);
    install_procedure_group($database, $database_name, $owner, 'admin', [$accounts['admin']]);
    install_procedure_group($database, $database_name, $owner, 'api', [$accounts['api']]);
    install_procedure_group($database, $database_name, $owner, 'shared', $accounts);
    $database->execute_query('CALL procedure_create_first_administrator(?, ?)', [
        $settings['admin'], $settings['admin_password']
    ]);
    $database->query('DROP PROCEDURE procedure_create_first_administrator');
    save_runtime_configuration($destination, $configuration);
}

if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    try {
        $file = __DIR__.'/../config/install.php';
        if (!is_file($file)) {
            throw new RuntimeException('Missing install.php');
        }
        install(require $file, __DIR__.'/../config/local.php');
        echo "Installed. Remove config/install.php before serving requests.\n";
    } catch (Throwable $error) {
        fwrite(STDERR,"Setup failed at line ".$error->getLine()." (code ".$error->getCode()."). Check README.md.\n");
        exit(1);
    }
}
