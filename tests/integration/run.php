<?php
declare(strict_types=1);
require __DIR__.'/../../bin/setup.php';
ini_set('zend.exception_ignore_args','1');
umask(0077);
$project_directory = dirname(__DIR__,2);
$socket = getenv('YVS_TEST_SOCKET');
if (!$socket || !is_readable($socket)) {
    fwrite(STDERR,"Set YVS_TEST_SOCKET to a disposable local MySQL socket. See README.md.\n");
    exit(1);
}
function expect(bool $condition_met,string $label): void {
    if (!$condition_met) {
        throw new RuntimeException("FAIL $label");
    }
    echo "PASS $label\n";
}

/** Match the installed procedures to PHP, including operations without parameters. */
function verify_model_signatures(mysqli $database, array $application_classes): void
{
    $signatures = [];
    $parameters = $database->query(
        "SELECT routines.ROUTINE_NAME, parameters.PARAMETER_NAME
         FROM information_schema.ROUTINES AS routines
         LEFT JOIN information_schema.PARAMETERS AS parameters
           ON parameters.SPECIFIC_SCHEMA = routines.ROUTINE_SCHEMA
          AND parameters.SPECIFIC_NAME = routines.ROUTINE_NAME
          AND parameters.ROUTINE_TYPE = routines.ROUTINE_TYPE
         WHERE routines.ROUTINE_SCHEMA = DATABASE() AND routines.ROUTINE_TYPE = 'PROCEDURE'
         ORDER BY routines.ROUTINE_NAME, parameters.ORDINAL_POSITION"
    );
    foreach ($parameters as $parameter) {
        $procedure_name = $parameter['ROUTINE_NAME'];
        $signatures[$procedure_name] ??= [];
        if ($parameter['PARAMETER_NAME'] !== null) {
            $signatures[$procedure_name][] = $parameter['PARAMETER_NAME'];
        }
    }

    foreach ($application_classes as $class_name => $source_path) {
        if (!str_starts_with($source_path, 'Models/')) {
            continue;
        }
        foreach ((new ReflectionClass($class_name))->getMethods(ReflectionMethod::IS_PUBLIC) as $operation) {
            if ($operation->isConstructor()) {
                continue;
            }
            $procedure_name = 'procedure_'.$operation->name;
            $expected_parameters = array_map(
                fn(ReflectionParameter $parameter) => 'var_'.$parameter->name,
                $operation->getParameters()
            );
            expect(($signatures[$procedure_name] ?? null) === $expected_parameters,
                "$class_name matches $procedure_name");
        }
    }
}

/** Send JSON for a service or submit the browser form using its current session. */
function send_http_request(string $path,int $status=200,?array $request_data=null,array $service_credentials=[]): string {
    global $server_url,$cookie,$csrf_token;
    $headers = ['Connection: close'];
    $options = ['ignore_errors'=>true,'follow_location'=>0,'timeout'=>60,'method'=>$request_data===null?'GET':'POST'];
    if ($service_credentials) {
        [$service_id,$service_token] = $service_credentials;
        $headers[] = "X-Service-ID: $service_id";
        $headers[] = "Authorization: Bearer $service_token";
        $headers[] = 'Content-Type: application/json';
        if ($request_data!==null) {
            $options['content'] = json_encode($request_data);
        }
    } else {
        $headers[] = "Cookie: $cookie";
        if ($request_data!==null) {
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
            $options['content'] = http_build_query($request_data+['csrf'=>$csrf_token]);
        }
    }
    $options['header'] = $headers;
    $stream = fopen($server_url.$path,'rb',false,stream_context_create(['http'=>$options]));
    if ($stream === false) {
        throw new RuntimeException("No response from $path");
    }
    $body = stream_get_contents($stream);
    $response_headers = stream_get_meta_data($stream)['wrapper_data'];
    fclose($stream);
    if (!str_contains($response_headers[0]," $status ")) {
        throw new RuntimeException("$path expected $status received ".$response_headers[0]);
    }
    foreach ($response_headers as $header) {
        if (preg_match('/^Set-Cookie: ([^;]+)/i',$header,$matches)) {
            $cookie = $matches[1];
        }
    }
    if (preg_match('/name="csrf" value="([a-f0-9]+)"/',$body,$matches)) {
        $csrf_token=$matches[1];
    }
    return $body;
}
function send_api_request(string $path,int $status,?array $request_data,array $service_credentials): array {
    return json_decode(send_http_request('/api/v1/'.$path,$status,$request_data,$service_credentials),true,8,JSON_THROW_ON_ERROR);
}
function extract_issued_token(string $html): string {
    if (!preg_match('/save this token now: ([a-f0-9]{64})/',$html,$matches)) {
        throw new RuntimeException('Missing token');
    }
    return $matches[1];
}

$test_database_name = 'yvstest'.bin2hex(random_bytes(5));
$test_directory = sys_get_temp_dir().'/'.$test_database_name;
$connection = ['localhost',getenv('YVS_TEST_USER') ?: 'root',getenv('YVS_TEST_PASSWORD') ?: '', '',3306,$socket];
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$fixture_database = new mysqli(...$connection);
$fixture_database->query("CREATE DATABASE $test_database_name");
try {
    $fixture_database->select_db($test_database_name);
    $connection[3]=$test_database_name;
    $password=RandomToken::generate();
    $setup=['connection'=>$connection,'admin'=>'tester','admin_password'=>$password,
        'account_host'=>'localhost','origin'=>'https://example.invalid'];
    mkdir($test_directory,0700);
    foreach (['public','src','templates','config'] as $directory) {
        mkdir("$test_directory/$directory",0700);
    }
    foreach (['public/index.php','templates/page.php'] as $file) {
        copy("$project_directory/$file","$test_directory/$file");
    }
    // Mirror the runtime class map without copying local configuration or examples.
    foreach (['bootstrap.php', ...array_values($application_classes)] as $file) {
        $destination = "$test_directory/src/$file";
        if (!is_dir(dirname($destination))) {
            mkdir(dirname($destination), 0700);
        }
        copy("$project_directory/src/$file", $destination);
    }
    $test_configuration_file="$test_directory/config/local.php";
    $installation_file = "$test_directory/config/install.php";
    save_runtime_configuration($installation_file, $setup);
    install($installation_file, $test_configuration_file);
    expect(!file_exists($installation_file), 'installation credentials removed');
    $routine_definers = $fixture_database->query(
        'SELECT DISTINCT DEFINER, SECURITY_TYPE FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE()'
    )->fetch_all(MYSQLI_NUM);
    $database_administrator = $fixture_database->query('SELECT CURRENT_USER()')->fetch_row()[0];
    expect($routine_definers === [[$database_administrator, 'DEFINER']], 'routines use existing database administrator');
    verify_model_signatures($fixture_database, $application_classes);
    $salt = random_bytes(32);
    foreach (["short\0password ", random_bytes(80)] as $sample) {
        $derived = $fixture_database->execute_query(
            'SELECT derive_password_digest(?, ?)', [$sample, $salt]
        )->fetch_row()[0];
        $expected = hash_pbkdf2('sha256', $sample, $salt, 600000, 32, true);
        expect(hash_equals($expected, $derived), 'database PBKDF2 interoperability');
    }
    $configuration=require $test_configuration_file;
    expect(array_keys($configuration) === ['origin', 'key', 'admin', 'api']
        && $configuration['admin'][1] === $test_database_name.'_admin'
        && $configuration['api'][1] === $test_database_name.'_api', 'runtime configuration contains only web accounts');
    $configuration['test_mailbox']="$test_directory/mail";
    file_put_contents($test_configuration_file,"<?php return ".var_export($configuration,true).";");
    try {
        save_runtime_configuration($installation_file, $setup);
        install($installation_file, $test_configuration_file);
        throw new LogicException('Reinstallation accepted');
    } catch (RuntimeException $exception) {
        expect(str_contains($exception->getMessage(),'existing'),'installation guard');
    }

    unlink($installation_file);

    // SHOW GRANTS also lists USAGE, MySQL's entry for an account with no global privileges.
    foreach (['api', 'admin'] as $role) {
        $runtime_database = new mysqli(...$configuration[$role]);
        foreach ($runtime_database->query('SHOW GRANTS')->fetch_all(MYSQLI_NUM) as [$grant]) {
            $allowed = str_starts_with($grant, 'GRANT USAGE ON *.* TO ')
                || str_starts_with($grant, "GRANT EXECUTE ON PROCEDURE `$test_database_name`.");
            expect($allowed && !str_contains($grant, 'WITH GRANT OPTION'), "$role has only per-procedure execution rights");
        }
        $runtime_database->close();
    }

    // Verify role isolation before starting HTTP requests.
    $api_connection=new mysqli(...$configuration['api']);
    foreach (['CALL procedure_derive_new_password(NULL,@salt,@digest)', 'SELECT * FROM users','CALL procedure_list_service_requests_and_accounts()','UPDATE services SET service_state=service_state'] as $forbidden_sql) {
        try {
            $api_connection->query($forbidden_sql);
            throw new LogicException('Excess privileges');
        } catch (mysqli_sql_exception $exception) {
            expect(in_array($exception->getCode(),[1142,1370],true),"denied $forbidden_sql");
        }
    }
    $admin_connection=new mysqli(...$configuration['admin']);
    try {
        $admin_connection->query('CALL procedure_count_active_user_sessions(1, NULL)');
        throw new LogicException('Admin unexpectedly accessed API routine');
    } catch (mysqli_sql_exception $exception) {
        expect($exception->getCode()===1370,'admin cannot call session procedures');
    }

    // Start the test application on loopback with an isolated browser session.
    $probe=stream_socket_server('tcp://127.0.0.1:0');
    $address=stream_socket_get_name($probe,false);
    fclose($probe);
    $server_url='http://'.$address;
    $cookie=$csrf_token='';
    $server=proc_open([PHP_BINARY,'-d',"session.save_path=$test_directory",'-S',$address,'-t','public','public/index.php'],
        [0=>['file','/dev/null','r'],1=>['file','/dev/null','w'],2=>['file','/dev/null','w']],$pipes, $test_directory,
        // The child needs the same PHP modules, never the installer credentials.
        array_intersect_key(getenv(), array_flip(['PHPRC', 'PHP_INI_SCAN_DIR', 'LD_LIBRARY_PATH']))
    );
    for ($attempt=0;$attempt<100;$attempt++) {
        if ($connection_probe=@stream_socket_client("tcp://$address",$errno,$msg,0.1)) {
            fclose($connection_probe);
            break;
        }
        usleep(20000);
    }
    if (!$connection_probe) {
        throw new RuntimeException('The local PHP test server did not start');
    }

    // Registration, administrator login and approval
    $registration_form = send_http_request('/');
    foreach (['service_name', 'recovery_email', 'allowed_networks', 'password'] as $field_name) {
        expect(str_contains($registration_form, 'name="'.$field_name.'"'), "form contains $field_name");
    }
    send_http_request('/',403,['csrf'=>'bad']);
    foreach (['First','Second'] as $service) {
        send_http_request('/',200,['service_name'=>$service,'recovery_email'=>'test@example.org','password'=>$password]);
    }
    $distinct_salts = $fixture_database->query('SELECT COUNT(DISTINCT password_salt) FROM services')->fetch_row()[0];
    expect((int)$distinct_salts === 2, 'equal passwords have independent salts');
    $registration_request=['password'=>$password];
    send_api_request('users',401,$registration_request,[1,RandomToken::generate()]);
    send_http_request('/admin',401,['administrator_login'=>'tester','password'=>'bad']);
    $html=send_http_request('/admin',200,['administrator_login'=>'tester','password'=>$password]);
    expect(str_contains($html,'First') && str_contains($html,'Second'),'pending requests and admin login');
    send_http_request('/admin',200,['service_id'=>2,'action'=>'reject']);
    send_http_request('/admin',409,['service_id'=>2,'action'=>'approve']);
    send_http_request('/',200,['service_name'=>'Third','recovery_email'=>'test@example.org','password'=>$password]);
    $approval_action=['action'=>'approve'];
    $service_credentials=[1,extract_issued_token(send_http_request('/admin',200,$approval_action+['service_id'=>1]))];
    $other_service_credentials=[3,extract_issued_token(send_http_request('/admin',200,$approval_action+['service_id'=>3]))];
    send_http_request('/admin',409,$approval_action+['service_id'=>1]);
    send_http_request('/admin', 422, ['service_id' => 'invalid', 'action' => 'disable']);
    send_http_request('/admin', 422, ['service_id' => 1, 'action' => 'networks', 'allowed_networks' => 'invalid']);
    $network_form=['action'=>'networks','service_id'=>1];
    send_http_request('/admin',200,$network_form+['allowed_networks'=>'192.0.2.0/24']);
    send_api_request('users',401,$registration_request,$service_credentials);
    send_http_request('/admin',200,$network_form+['allowed_networks'=>'127.0.0.1']);

    // Verify that the API hides database permission failures.
    $access_routine = "`$test_database_name`.procedure_get_service_token_access";
    $api_account = "'{$test_database_name}_api'@'localhost'";
    $fixture_database->query("REVOKE EXECUTE ON PROCEDURE $access_routine FROM $api_account");
    $denied = send_api_request('users', 500, $registration_request, $service_credentials);
    expect($denied === ['status' => 'server_error'], 'denied procedure exposes no database details');
    $fixture_database->query("GRANT EXECUTE ON PROCEDURE $access_routine TO $api_account");

    // User login, service isolation, expiry and cleanup
    $user_id=send_api_request('users',201,$registration_request,$service_credentials)['user_id'];
    $verified_user = $api_connection->execute_query(
        'CALL procedure_verify_user_password(?, ?, ?)', [1, $user_id, $password]
    )->fetch_assoc();
    expect(array_keys($verified_user) === ['password_change_suggested'], 'login returns no hash or salt');
    $api_connection->close();
    $user_fields=['user_id'=>$user_id];
    $login_request=$user_fields+$registration_request;
    send_api_request('sessions',401,$login_request,$other_service_credentials);
    send_api_request('sessions',401,$user_fields+['password'=>'wrong'],$service_credentials);
    send_api_request('sessions/check', 401, $user_fields + ['session_id' => []], $service_credentials);
    send_api_request('sessions/check', 401, $user_fields, $service_credentials);
    $first_session=send_api_request('sessions',200,$login_request,$service_credentials);
    $second_session=send_api_request('sessions',200,$login_request,$service_credentials);
    $session_check=$user_fields+['session_id'=>$first_session['session_id']];
    $session_count_path="users/$user_id/sessions/count";
    expect(send_api_request($session_count_path,200,null,$service_credentials)['active_sessions']===2,'two sessions');
    send_api_request($session_count_path,404,null,$other_service_credentials);
    send_api_request('sessions/check',401,$session_check,$other_service_credentials);
    send_api_request('sessions/check',401,$user_fields+['session_id'=>RandomToken::generate()],$service_credentials);
    $fixture_database->query('UPDATE users SET password_set_at=UTC_TIMESTAMP()-INTERVAL 7 MONTH');
    $fixture_database->query('UPDATE sessions SET last_activity_at=UTC_TIMESTAMP()-INTERVAL 14 DAY');
    $refreshed_session=send_api_request('sessions/check',200,$session_check,$service_credentials);
    expect($refreshed_session['password_change_suggested'] && abs(strtotime($refreshed_session['expires_at'])-time()-15*86400)<10,'sliding expiry and advisory');
    $fixture_database->query('UPDATE sessions SET last_activity_at=UTC_TIMESTAMP()-INTERVAL 16 DAY WHERE last_activity_at<UTC_TIMESTAMP()-INTERVAL 1 DAY');
    expect(send_api_request($session_count_path,200,null,$service_credentials)['active_sessions']===1,'exclude expired before cleanup');
    $expired_session_response=send_api_request('sessions/check',401,$user_fields+['session_id'=>$second_session['session_id']],$service_credentials);
    expect($expired_session_response['status']==='authentication_required','expired session cannot renew');
    $session_count=fn()=>(int)$fixture_database->query('SELECT COUNT(*) FROM sessions')->fetch_row()[0];
    expect($session_count()===2,'cleanup interval');
    $fixture_database->query('UPDATE users SET last_session_cleanup_at=UTC_TIMESTAMP()-INTERVAL 25 HOUR');
    send_api_request($session_count_path,200,null,$service_credentials);
    expect($session_count() === 2, 'count never deletes expired sessions');
    send_api_request('sessions/check', 200, $session_check, $service_credentials);
    expect($session_count() === 1, 'successful refresh performs due cleanup');
    $fixture_database->query('UPDATE services SET token_issued_at=UTC_TIMESTAMP()-INTERVAL 4 HOUR WHERE service_id=1');

    // Verify the overlap window and reject the previous token after expiry.
    $replacement_token=send_api_request($session_count_path,200,null,$service_credentials)['new_token'];
    expect($replacement_token!==$service_credentials[1] && send_api_request($session_count_path,200,null,$service_credentials)['new_token']===$replacement_token,'repeat same replacement');
    $rotated_credentials=[1,$replacement_token];
    send_api_request($session_count_path,200,null,$rotated_credentials);
    $fixture_database->query('UPDATE services SET token_issued_at=UTC_TIMESTAMP()-INTERVAL 10 SECOND WHERE service_id=1');
    send_api_request($session_count_path,401,null,$service_credentials);
    send_api_request($session_count_path,200,null,$rotated_credentials);

    // Recovery, replay protection and immediate revocation
    send_http_request('/recover',200,['service_id'=>1,'password'=>'wrong']);
    expect(!is_file("$test_directory/mail"),'wrong password sends no email');
    send_http_request('/recover',200,['service_id'=>1]+$registration_request);
    preg_match('/#1:([a-f0-9]{64})/',file_get_contents("$test_directory/mail"),$matches);
    $confirm=['service_id'=>1,'recovery_code'=>$matches[1]];
    $confirmation_form = send_http_request('/confirm');
    expect(str_contains($confirmation_form, 'name="service_id"')
        && str_contains($confirmation_form, 'name="recovery_code"'), 'confirmation form field names');
    send_api_request($session_count_path,200,null,$rotated_credentials);
    $fixture_database->query('UPDATE services SET recovery_expires_at=UTC_TIMESTAMP()-INTERVAL 1 SECOND WHERE service_id=1');
    send_http_request('/confirm',400,$confirm);
    send_http_request('/recover',200,['service_id'=>1]+$registration_request);
    preg_match('/#1:([a-f0-9]{64})/',file_get_contents("$test_directory/mail"),$matches);
    $confirm=['service_id'=>1,'recovery_code'=>$matches[1]];
    $recovered_credentials=[1,extract_issued_token(send_http_request('/confirm',200,$confirm))];
    send_http_request('/confirm',400,$confirm);
    send_api_request($session_count_path,401,null,$rotated_credentials);
    send_api_request($session_count_path,200,null,$recovered_credentials);
    send_http_request('/admin',200,['service_id'=>1,'action'=>'disable']);
    send_api_request($session_count_path,401,null,$recovered_credentials);
    $enabled_credentials=[1,extract_issued_token(send_http_request('/admin',200,['service_id'=>1,'action'=>'enable']))];
    send_api_request($session_count_path,401,null,$recovered_credentials);
    send_api_request($session_count_path,200,null,$enabled_credentials);
    $fixture_database->query('UPDATE services SET token_issued_at=UTC_TIMESTAMP()-INTERVAL 4 HOUR WHERE service_id=1');
    $failed_login=send_api_request('sessions',401,$user_fields+['password'=>'wrong'],$enabled_credentials);
    expect(isset($failed_login['new_token']) && $failed_login['status']==='invalid_credentials','replacement on errors');
    send_api_request($session_count_path,200,null,[1,$failed_login['new_token']]);
    $reset_token=extract_issued_token(send_http_request('/admin',200,['action'=>'reset','service_id'=>1]));
    send_api_request($session_count_path,401,null,[1,$failed_login['new_token']]);
    send_api_request($session_count_path,200,null,[1,$reset_token]);
    send_http_request('/admin',400,['action'=>'unknown','service_id'=>1]);
    send_http_request('/admin',303,['action'=>'logout']);
    expect(!str_contains(send_http_request('/admin'),'First'),'logout');
    echo "PASS integration, rotation, isolation and recovery\n";
} finally {
    if (isset($server) && is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
    if (is_dir($test_directory)) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($test_directory,FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST) as $entry) {
            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }
        rmdir($test_directory);
    }
    $fixture_database->query("DROP DATABASE $test_database_name");
    foreach (['admin','api'] as $role) {
        $fixture_database->query("DROP USER IF EXISTS '{$test_database_name}_{$role}'@'localhost'");
    }
}
