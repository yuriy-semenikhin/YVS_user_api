<?php
declare(strict_types=1);
require __DIR__.'/../../src/bootstrap.php';

function check(bool $ok): void {
    if (!$ok) {
        throw new RuntimeException('Unit check failed');
    }
}
check(NetworkAllowlist::allows_client_address('', '::1'));
check(NetworkAllowlist::allows_client_address('10.0.0.0/9, ::1','10.127.1.1'));
check(!NetworkAllowlist::allows_client_address('10.0.0.0/9','10.128.1.1'));
check(NetworkAllowlist::allows_client_address('2001:db8::/32','2001:db8::42'));
check(!NetworkAllowlist::allows_client_address('::1','127.0.0.1'));
check(NetworkAllowlist::allows_client_address('0.0.0.0/0', '203.0.113.1'));
check(NetworkAllowlist::allows_client_address('2001:db8::/33', '2001:db8:7fff::1'));
check(!NetworkAllowlist::allows_client_address('2001:db8::/33', '2001:db8:8000::1'));
foreach (['127.0.0.1/33','::/129','bad','::1,invalid'] as $invalid_network) {
    try {
        NetworkAllowlist::allows_client_address($invalid_network,'::1');
        check(false);
    } catch (Problem $error) {
        check($error->getCode()===422);
    }
}
$encryption_key = RandomToken::generate();
[$service_token,$new_token_hash,$encrypted_service_token] = ServiceToken::issue_service_token($encryption_key);
check(ServiceToken::decrypt($encrypted_service_token,$encryption_key)===$service_token && $new_token_hash===hash('sha256',$service_token));
$rejected_wrong_key = false;
try {
    ServiceToken::decrypt($encrypted_service_token,RandomToken::generate());
} catch (RuntimeException $error) {
    $rejected_wrong_key = true;
}
check($rejected_wrong_key);
foreach ([12, 1024] as $length) {
    PasswordPolicy::validate_new_password(str_repeat('x', $length));
}
foreach ([11, 1025] as $length) {
    try {
        PasswordPolicy::validate_new_password(str_repeat('x', $length));
        check(false);
    } catch (Problem $error) {
        check($error->getMessage() === 'password_length');
    }
}
echo "PASS password lengths, token encryption and IP restrictions\n";

foreach ($application_classes as $class_name => $source_path) {
    check(class_exists($class_name));
    check(basename($source_path) === $class_name . '.php');
    check((new ReflectionClass($class_name))->getFileName() === realpath(__DIR__.'/../../src/'.$source_path));
    if (str_starts_with($source_path, 'Models/') || str_starts_with($source_path, 'Database/')) {
        continue;
    }
    $source = file_get_contents(__DIR__.'/../../src/'.$source_path);
    check(!preg_match('/\b(DB_class|mysqli|call_stored_procedure|fetch_procedure_row|procedure_\w+)\b/i', $source));
}
$loaded_classes = array_diff(get_declared_classes(), array_keys($application_classes));
foreach ($loaded_classes as $class_name) {
    $filename = (new ReflectionClass($class_name))->getFileName();
    if ($filename && str_starts_with($filename, realpath(__DIR__.'/../../src').'/')) {
        throw new RuntimeException("Unexpected additional class $class_name in $filename");
    }
}
echo "PASS class loading and database boundaries\n";

check(ServiceId::is_valid_service_id('1'));
check(ServiceId::is_valid_service_id(str_repeat('9', 18)));
foreach (['', '0', '01', '-1', "1\n", str_repeat('9', 19)] as $invalid_id) {
    check(!ServiceId::is_valid_service_id($invalid_id));
}
echo "PASS shared service ID validation\n";
