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

/** Match the procedures visible to the runtime account to the public model operations. */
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
            unset($signatures[$procedure_name]);
        }
    }
    expect($signatures === [], 'runtime account can execute exactly the model procedures');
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
            $options['content'] = http_build_query($request_data+['csrf_token'=>$csrf_token]);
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
    if ($status === 303) {
        expect(in_array('Location: /admin', $response_headers, true), 'redirect to administrator page');
    }
    foreach ($response_headers as $header) {
        if (preg_match('/^Set-Cookie: ([^;]+)/i',$header,$matches)) {
            $cookie = $matches[1];
        }
    }
    if (preg_match('/name="csrf_token" value="([a-f0-9]+)"/',$body,$matches)) {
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
$runtime_username = $test_database_name.'_api';
$runtime_account = "'$runtime_username'@'localhost'";
$test_directory = sys_get_temp_dir().'/'.$test_database_name;
$connection = ['localhost',getenv('YVS_TEST_USER') ?: 'root',getenv('YVS_TEST_PASSWORD') ?: '', '',3306,$socket];
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$fixture_database = new mysqli(...$connection);
$fixture_database->query("CREATE DATABASE $test_database_name");
try {
    $fixture_database->select_db($test_database_name);
    $connection[3]=$test_database_name;
    $password=RandomToken::generate();
    $setup=['connection'=>$connection,'administrator_login'=>'tester','administrator_password'=>$password,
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
    $salt = random_bytes(32);
    foreach (["short\0password ", random_bytes(80)] as $sample) {
        $derived = $fixture_database->execute_query(
            'SELECT derive_password_digest(?, ?)', [$sample, $salt]
        )->fetch_row()[0];
        $expected = hash_pbkdf2('sha256', $sample, $salt, 600000, 32, true);
        expect(hash_equals($expected, $derived), 'database PBKDF2 interoperability');
    }
    $configuration=require $test_configuration_file;
    expect(array_keys($configuration) === ['origin', 'encryption_key', 'connection']
        && $configuration['connection'][1] === $runtime_username, 'one runtime connection in configuration');
    $installed_accounts = $fixture_database->execute_query(
        'SELECT User, Host FROM mysql.user WHERE User LIKE ?', [$test_database_name.'%']
    )->fetch_all(MYSQLI_NUM);
    expect($installed_accounts === [[$runtime_username, 'localhost']], 'setup created one MySQL account');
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
    $runtime_database = new mysqli(...$configuration['connection']);
    foreach ($runtime_database->query('SHOW GRANTS')->fetch_all(MYSQLI_NUM) as [$grant]) {
        $allowed = str_starts_with($grant, 'GRANT USAGE ON *.* TO ')
            || str_starts_with($grant, "GRANT EXECUTE ON PROCEDURE `$test_database_name`.");
        expect($allowed && !str_contains($grant, 'WITH GRANT OPTION'), 'runtime privileges limited to per-procedure EXECUTE');
    }
    verify_model_signatures($runtime_database, $application_classes);

    foreach (['CALL procedure_derive_new_password(NULL,@salt,@digest)', 'SELECT * FROM users', 'SELECT * FROM policy_settings',
        'UPDATE policy_settings SET setting_value=1', 'UPDATE services SET service_state=service_state'] as $forbidden_sql) {
        try {
            $runtime_database->query($forbidden_sql);
            throw new LogicException('Excess privileges');
        } catch (mysqli_sql_exception $exception) {
            expect(in_array($exception->getCode(),[1142,1370],true),"denied $forbidden_sql");
        }
    }
    // Exercise the same policy updates a DBA makes while requests are served.
    $set_policy = static function (string $name, int $value) use ($fixture_database): void {
        $fixture_database->execute_query(
            'UPDATE policy_settings SET setting_value=? WHERE setting_name=?', [$value, $name]
        );
    };
    foreach (['session_lifetime_days' => 0, 'token_rotation_interval_seconds' => 10, 'token_overlap_seconds' => 10801] as $name => $value) {
        try {
            $set_policy($name, $value);
            throw new LogicException("Invalid setting accepted: $name");
        } catch (mysqli_sql_exception $error) {
            expect(in_array($error->getCode(), [3819, 1644], true), "reject invalid $name");
        }
    }
    $rate_model = new RateLimitModel(new DB_class($configuration['connection']));
    $bucket = RandomToken::generate();
    $set_policy('registration_attempt_limit', 1);
    expect($rate_model->record_rate_limit_attempt($bucket, 'registration')['allowed']
        && !$rate_model->record_rate_limit_attempt($bucket, 'registration')['allowed'], 'changed attempt limit');
    $fixture_database->query('UPDATE attempts SET window_started_at=UTC_TIMESTAMP()-INTERVAL 30 SECOND');
    $set_policy('rate_limit_window_seconds', 20);
    expect((bool)$rate_model->record_rate_limit_attempt($bucket, 'registration')['allowed'], 'changed attempt window');
    $set_policy('registration_attempt_limit', 10);
    $set_policy('rate_limit_window_seconds', 300);
    $fixture_database->query("DELETE FROM policy_settings WHERE setting_name='registration_attempt_limit'");
    try {
        $rate_model->record_rate_limit_attempt($bucket, 'registration');
        throw new LogicException('Missing limit allowed');
    } catch (mysqli_sql_exception $error) {
        expect($error->getCode() === 1644, 'missing limit fails closed');
    }
    $fixture_database->query("INSERT INTO policy_settings VALUES ('registration_attempt_limit',10)");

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
    send_http_request('/',403,['csrf_token'=>'bad']);
    foreach (['First','Second'] as $service) {
        send_http_request('/',200,['service_name'=>$service,'recovery_email'=>'test@example.org','password'=>$password]);
    }
    $distinct_salts = $fixture_database->query('SELECT COUNT(DISTINCT password_salt) FROM services')->fetch_row()[0];
    expect((int)$distinct_salts === 2, 'equal passwords have independent salts');
    $registration_request=['password'=>$password];
    send_api_request('users',401,$registration_request,[1,RandomToken::generate()]);
    send_http_request('/admin', 303, ['action'=>'approve', 'service_id'=>1]);
    $service_state = $fixture_database->query('SELECT service_state FROM services WHERE service_id=1')->fetch_row()[0];
    expect($service_state === 'pending', 'approval requires an authenticated administrator');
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
    $fixture_database->query("REVOKE EXECUTE ON PROCEDURE $access_routine FROM $runtime_account");
    $denied = send_api_request('users', 500, $registration_request, $service_credentials);
    expect($denied === ['status' => 'server_error'], 'denied procedure exposes no database details');
    $fixture_database->query("GRANT EXECUTE ON PROCEDURE $access_routine TO $runtime_account");

    // User login, service isolation, expiry and cleanup
    $user_id=send_api_request('users',201,$registration_request,$service_credentials)['user_id'];
    $verified_user = $runtime_database->execute_query(
        'CALL procedure_verify_user_password(?, ?, ?)', [1, $user_id, $password]
    )->fetch_assoc();
    expect(array_keys($verified_user) === ['password_change_suggested'], 'login returns no hash or salt');
    $runtime_database->close();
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
    $set_policy('password_change_advice_months', 8);
    $set_policy('session_lifetime_days', 2);
    $changed_session = send_api_request('sessions/check',200,$session_check,$service_credentials);
    expect(!$changed_session['password_change_suggested']
        && abs(strtotime($changed_session['expires_at'])-time()-2*86400)<10, 'changed lifetime and calendar advice');
    $set_policy('password_change_advice_months', 6);
    $set_policy('session_lifetime_days', 15);
    $refreshed_session=send_api_request('sessions/check',200,$session_check,$service_credentials);
    expect($refreshed_session['password_change_suggested'] && abs(strtotime($refreshed_session['expires_at'])-time()-15*86400)<10,'sliding expiry and advisory');
    $fixture_database->query('UPDATE sessions SET expires_at=UTC_TIMESTAMP()-INTERVAL 1 SECOND WHERE last_activity_at<UTC_TIMESTAMP()-INTERVAL 1 DAY');
    $set_policy('session_lifetime_days', 30);
    expect(send_api_request($session_count_path,200,null,$service_credentials)['active_sessions']===1,'exclude expired before cleanup');
    $expired_session_response=send_api_request('sessions/check',401,$user_fields+['session_id'=>$second_session['session_id']],$service_credentials);
    expect($expired_session_response['status']==='authentication_required','expired session cannot renew');
    $session_count=fn()=>(int)$fixture_database->query('SELECT COUNT(*) FROM sessions')->fetch_row()[0];
    expect($session_count()===2,'cleanup interval');
    $set_policy('session_cleanup_interval_hours', 1);
    $fixture_database->query('UPDATE users SET last_session_cleanup_at=UTC_TIMESTAMP()-INTERVAL 2 HOUR');
    send_api_request($session_count_path,200,null,$service_credentials);
    expect($session_count() === 2, 'count never deletes expired sessions');
    send_api_request('sessions/check', 200, $session_check, $service_credentials);
    expect($session_count() === 1, 'successful refresh performs due cleanup');
    $set_policy('token_rotation_interval_seconds', 900);
    $set_policy('token_overlap_seconds', 60);
    $fixture_database->query('UPDATE services SET token_issued_at=UTC_TIMESTAMP()-INTERVAL 20 MINUTE WHERE service_id=1');

    // Verify the overlap window and reject the previous token after expiry.
    $replacement_token=send_api_request($session_count_path,200,null,$service_credentials)['new_token'];
    expect($replacement_token!==$service_credentials[1] && send_api_request($session_count_path,200,null,$service_credentials)['new_token']===$replacement_token,'repeat same replacement');
    $rotated_credentials=[1,$replacement_token];
    send_api_request($session_count_path,200,null,$rotated_credentials);
    expect((int)$fixture_database->query('SELECT TIMESTAMPDIFF(SECOND, token_issued_at, previous_token_expires_at)
        FROM services WHERE service_id=1')->fetch_row()[0] === 60, 'changed overlap stored at rotation');
    $fixture_database->query('UPDATE services SET previous_token_expires_at=UTC_TIMESTAMP() WHERE service_id=1');
    $set_policy('token_overlap_seconds', 120);
    $fixture_database->query("DELETE FROM policy_settings WHERE setting_name='token_overlap_seconds'");
    $missing = send_api_request($session_count_path,500,null,$rotated_credentials);
    expect($missing === ['status'=>'server_error'], 'missing overlap fails without leaking SQL details');
    try {
        $fixture_database->query("INSERT INTO policy_settings VALUES ('token_overlap_seconds',900)");
        throw new LogicException('Invalid restored overlap accepted');
    } catch (mysqli_sql_exception $error) {
        expect($error->getCode() === 1644, 'restored overlap must be shorter than rotation');
    }
    $fixture_database->query("INSERT INTO policy_settings VALUES ('token_overlap_seconds',120)");
    send_api_request($session_count_path,401,null,$service_credentials);
    send_api_request($session_count_path,200,null,$rotated_credentials);

    // Recovery, replay protection and immediate revocation
    send_http_request('/recover',200,['service_id'=>1,'password'=>'wrong']);
    expect(!is_file("$test_directory/mail"),'wrong password sends no email');
    $set_policy('recovery_link_lifetime_minutes', 7);
    send_http_request('/recover',200,['service_id'=>1]+$registration_request);
    $deadline = $fixture_database->query("SELECT DATE_FORMAT(recovery_expires_at,'%Y-%m-%d %H:%i:%s UTC')
        FROM services WHERE service_id=1")->fetch_row()[0];
    expect(abs(strtotime($deadline)-time()-420)<10 && str_contains(file_get_contents("$test_directory/mail"), $deadline),
        'email shows the stored recovery deadline');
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
    $duplicate = send_http_request('/',200,['service_name'=>'First','recovery_email'=>'test@example.org','password'=>$password]);
    expect(str_contains($duplicate, 'New requests are pending administrator approval.')
        && (int)$fixture_database->query('SELECT COUNT(*) FROM services')->fetch_row()[0] === 3,
        'duplicate name and email keep the public notice without inserting');

    $set_policy('administrator_idle_timeout_seconds', 1);
    send_http_request('/admin');
    sleep(2);
    $set_policy('administrator_idle_timeout_seconds', 1800);
    $attempts = fn() => $fixture_database->query('SELECT SUM(attempt_count) FROM attempts')->fetch_row()[0];
    $before = $attempts();
    send_http_request('/admin',303,['action'=>'disable','service_id'=>1]);
    expect($attempts() === $before && !str_contains(send_http_request('/admin'), 'First'),
        'expired action redirects without login attempt or session revival');
    send_api_request($session_count_path,200,null,[1,$reset_token]);
    send_http_request('/admin',200,['administrator_login'=>'tester','password'=>$password]);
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
    $fixture_database->query("DROP USER IF EXISTS $runtime_account");
}
