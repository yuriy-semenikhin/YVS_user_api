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
function expect(bool $ok,string $label): void {
    if (!$ok) {
        throw new RuntimeException("FAIL $label");
    }
    echo "PASS $label\n";
}
function send_http_request(string $path,int $status=200,?array $data=null,array $credentials=[]): string {
    global $server_url,$cookie,$csrf_token;
    $headers = ['Connection: close'];
    $options = ['ignore_errors'=>true,'follow_location'=>0,'timeout'=>60,'method'=>$data===null?'GET':'POST'];
    if ($credentials) {
        [$user_id,$token] = $credentials;
        $headers[] = "X-Service-ID: $user_id";
        $headers[] = "Authorization: Bearer $token";
        $headers[] = 'Content-Type: application/json';
        if ($data!==null) {
            $options['content'] = json_encode($data);
        }
    } else {
        $headers[] = "Cookie: $cookie";
        if ($data!==null) {
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
            $options['content'] = http_build_query($data+['csrf'=>$csrf_token]);
        }
    }
    $options['header'] = $headers;
    $stream = fopen($server_url.$path,'rb',false,stream_context_create(['http'=>$options]));
    $body = stream_get_contents($stream);
    $lines = stream_get_meta_data($stream)['wrapper_data'];
    fclose($stream);
    if (!str_contains($lines[0]," $status ")) {
        throw new RuntimeException("$path expected $status received ".$lines[0].' '.(strlen($body)<40?$body:''));
    }
    foreach ($lines as $header) {
        if (preg_match('/^Set-Cookie: ([^;]+)/i',$header,$matches)) {
            $cookie = $matches[1];
        }
    }
    if (preg_match('/name="csrf" value="([a-f0-9]+)"/',$body,$matches)) {
        $csrf_token=$matches[1];
    }
    return $body;
}
function send_api_request(string $path,int $status,?array $data,array $service_credentials): array {
    return json_decode(send_http_request('/api/v1/'.$path,$status,$data,$service_credentials),true,8,JSON_THROW_ON_ERROR);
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
    foreach (['public','src','templates','config'] as $dir) {
        mkdir("$test_directory/$dir",0700);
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
    install($setup,$test_configuration_file);
    $salt = random_bytes(32);
    foreach (["short\0password ", random_bytes(80)] as $sample) {
        $derived = $fixture_database->execute_query(
            'SELECT derive_password_digest(?, ?)', [$sample, $salt]
        )->fetch_row()[0];
        $expected = hash_pbkdf2('sha256', $sample, $salt, 600000, 32, true);
        expect(hash_equals($expected, $derived), 'database PBKDF2 interoperability');
    }
    $configuration=require $test_configuration_file;
    $configuration['test_mailbox']="$test_directory/mail";
    file_put_contents($test_configuration_file,"<?php return ".var_export($configuration,true).";");
    try {
        install($setup,$test_configuration_file);
        throw new LogicException('Reinstallation accepted');
    } catch (RuntimeException $exception) {
        expect(str_contains($exception->getMessage(),'existing'),'installation guard');
    }
    $api_connection=new mysqli(...$configuration['api']);
    foreach (['CALL procedure_derive_new_password(NULL,@salt,@digest)', 'SELECT * FROM users','CALL procedure_list_service_requests_and_accounts()','UPDATE services SET state=state'] as $forbidden_sql) {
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
    $probe=stream_socket_server('tcp://127.0.0.1:0');
    $address=stream_socket_get_name($probe,false);
    fclose($probe);
    $server_url='http://'.$address;
    $cookie=$csrf_token='';
    $server=proc_open([PHP_BINARY,'-d',"session.save_path=$test_directory",'-S',$address,'-t','public','public/index.php'],
        [0=>['file','/dev/null','r'],1=>['file','/dev/null','w'],2=>['file','/dev/null','w']],$pipes,$test_directory,[]);
    for ($attempt=0;$attempt<100;$attempt++) {
        if ($connection_probe=@stream_socket_client("tcp://$address",$errno,$msg,0.1)) {
            fclose($connection_probe);
            break;
        }
        usleep(20000);
    }
    send_http_request('/');
    send_http_request('/',403,['csrf'=>'bad']);
    foreach (['First','Second'] as $service) {
        send_http_request('/',200,['name'=>$service,'email'=>'test@example.org','password'=>$password]);
    }
    $distinct_salts = $fixture_database->query('SELECT COUNT(DISTINCT password_salt) FROM services')->fetch_row()[0];
    expect((int)$distinct_salts === 2, 'equal passwords have independent salts');
    $registration=['password'=>$password];
    send_api_request('users',401,$registration,[1,RandomToken::generate()]);
    send_http_request('/admin',401,['login'=>'tester','password'=>'bad']);
    $html=send_http_request('/admin',200,['login'=>'tester','password'=>$password]);
    expect(str_contains($html,'First') && str_contains($html,'Second'),'pending requests and admin login');
    send_http_request('/admin',200,['id'=>2,'action'=>'reject']);
    send_http_request('/admin',409,['id'=>2,'action'=>'approve']);
    send_http_request('/',200,['name'=>'Third','email'=>'test@example.org','password'=>$password]);
    $approve=['action'=>'approve'];
    $service_credentials=[1,extract_issued_token(send_http_request('/admin',200,$approve+['id'=>1]))];
    $other_service_credentials=[3,extract_issued_token(send_http_request('/admin',200,$approve+['id'=>3]))];
    send_http_request('/admin',409,$approve+['id'=>1]);
    $network_form=['action'=>'networks','id'=>1];
    send_http_request('/admin',200,$network_form+['networks'=>'192.0.2.0/24']);
    send_api_request('users',401,$registration,$service_credentials);
    send_http_request('/admin',200,$network_form+['networks'=>'127.0.0.1']);
    $user_id=send_api_request('users',201,$registration,$service_credentials)['user_id'];
    $verified_user = $api_connection->execute_query(
        'CALL procedure_verify_user_password(?, ?, ?)', [1, $user_id, $password]
    )->fetch_assoc();
    expect(array_keys($verified_user) === ['password_change_suggested'], 'login returns no hash or salt');
    $api_connection->close();
    $user=['user_id'=>$user_id];
    $login=$user+$registration;
    send_api_request('sessions',401,$login,$other_service_credentials);
    send_api_request('sessions',401,$user+['password'=>'wrong'],$service_credentials);
    $first=send_api_request('sessions',200,$login,$service_credentials);
    $second=send_api_request('sessions',200,$login,$service_credentials);
    $check=$user+['session_id'=>$first['session_id']];
    $count="users/$user_id/sessions/count";
    expect(send_api_request($count,200,null,$service_credentials)['active_sessions']===2,'two sessions');
    send_api_request($count,404,null,$other_service_credentials);
    send_api_request('sessions/check',401,$check,$other_service_credentials);
    send_api_request('sessions/check',401,$user+['session_id'=>RandomToken::generate()],$service_credentials);
    $fixture_database->query('UPDATE users SET password_set_at=UTC_TIMESTAMP()-INTERVAL 7 MONTH');
    $fixture_database->query('UPDATE sessions SET last_activity_at=UTC_TIMESTAMP()-INTERVAL 14 DAY');
    $result=send_api_request('sessions/check',200,$check,$service_credentials);
    expect($result['password_change_suggested'] && abs(strtotime($result['expires_at'])-time()-15*86400)<10,'sliding expiry and advisory');
    $fixture_database->query('UPDATE sessions SET last_activity_at=UTC_TIMESTAMP()-INTERVAL 16 DAY WHERE last_activity_at<UTC_TIMESTAMP()-INTERVAL 1 DAY');
    expect(send_api_request($count,200,null,$service_credentials)['active_sessions']===1,'exclude expired before cleanup');
    $expired=send_api_request('sessions/check',401,$user+['session_id'=>$second['session_id']],$service_credentials);
    expect($expired['status']==='authentication_required','expired session cannot renew');
    $session_count=fn()=>(int)$fixture_database->query('SELECT COUNT(*) FROM sessions')->fetch_row()[0];
    expect($session_count()===2,'cleanup interval');
    $fixture_database->query('UPDATE users SET last_session_cleanup_at=UTC_TIMESTAMP()-INTERVAL 25 HOUR');
    send_api_request($count,200,null,$service_credentials);
    expect($session_count() === 2, 'count never deletes expired sessions');
    send_api_request('sessions/check', 200, $check, $service_credentials);
    expect($session_count() === 1, 'successful refresh performs due cleanup');
    $fixture_database->query('UPDATE services SET token_issued_at=UTC_TIMESTAMP()-INTERVAL 4 HOUR WHERE id=1');
    $replacement_token=send_api_request($count,200,null,$service_credentials)['new_token'];
    expect($replacement_token!==$service_credentials[1] && send_api_request($count,200,null,$service_credentials)['new_token']===$replacement_token,'repeat same replacement');
    $fresh=[1,$replacement_token];
    send_api_request($count,200,null,$fresh);
    $fixture_database->query('UPDATE services SET token_issued_at=UTC_TIMESTAMP()-INTERVAL 10 SECOND WHERE id=1');
    send_api_request($count,401,null,$service_credentials);
    send_api_request($count,200,null,$fresh);
    send_http_request('/recover',200,['id'=>1,'password'=>'wrong']);
    expect(!is_file("$test_directory/mail"),'wrong password sends no email');
    send_http_request('/recover',200,['id'=>1]+$registration);
    preg_match('/#1:([a-f0-9]{64})/',file_get_contents("$test_directory/mail"),$matches);
    $confirm=['id'=>1,'code'=>$matches[1]];
    send_http_request('/confirm');
    send_api_request($count,200,null,$fresh);
    $fixture_database->query('UPDATE services SET recovery_expires_at=UTC_TIMESTAMP()-INTERVAL 1 SECOND WHERE id=1');
    send_http_request('/confirm',400,$confirm);
    send_http_request('/recover',200,['id'=>1]+$registration);
    preg_match('/#1:([a-f0-9]{64})/',file_get_contents("$test_directory/mail"),$matches);
    $confirm=['id'=>1,'code'=>$matches[1]];
    $recovered=[1,extract_issued_token(send_http_request('/confirm',200,$confirm))];
    send_http_request('/confirm',400,$confirm);
    send_api_request($count,401,null,$fresh);
    send_api_request($count,200,null,$recovered);
    send_http_request('/admin',200,['id'=>1,'action'=>'disable']);
    send_api_request($count,401,null,$recovered);
    $renewed=[1,extract_issued_token(send_http_request('/admin',200,['id'=>1,'action'=>'enable']))];
    send_api_request($count,401,null,$recovered);
    send_api_request($count,200,null,$renewed);
    $fixture_database->query('UPDATE services SET token_issued_at=UTC_TIMESTAMP()-INTERVAL 4 HOUR WHERE id=1');
    $failed_login=send_api_request('sessions',401,$user+['password'=>'wrong'],$renewed);
    expect(isset($failed_login['new_token']) && $failed_login['status']==='invalid_credentials','replacement on errors');
    send_api_request($count,200,null,[1,$failed_login['new_token']]);
    $reset_token=extract_issued_token(send_http_request('/admin',200,['action'=>'reset','id'=>1]));
    send_api_request($count,401,null,[1,$failed_login['new_token']]);
    send_api_request($count,200,null,[1,$reset_token]);
    send_http_request('/admin',400,['action'=>'unknown','id'=>1]);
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
    foreach (['admin','api','owner'] as $role) {
        $fixture_database->query("DROP USER IF EXISTS '{$test_database_name}_{$role}'@'localhost'");
    }
}
