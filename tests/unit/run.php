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
foreach (['127.0.0.1/33','::/129','bad','::1,invalid'] as $invalid_network) {
    try {
        NetworkAllowlist::allows_client_address($invalid_network,'::1');
        check(false);
    } catch (Problem $error) {
        check($error->getCode()===422);
    }
}
$encryption_key = RandomToken::generate();
[$token,$hash,$encrypted_token] = ServiceToken::issue($encryption_key);
check(ServiceToken::decrypt($encrypted_token,$encryption_key)===$token && $hash===hash('sha256',$token));
$rejected_wrong_key = false;
try {
    ServiceToken::decrypt($encrypted_token,RandomToken::generate());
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
    if (str_starts_with($source_path, 'Models/') || str_starts_with($source_path, 'Database/')) {
        continue;
    }
    $source = file_get_contents(__DIR__.'/../../src/'.$source_path);
    check(!preg_match('/\b(DB_class|mysqli|call_stored_procedure|fetch_procedure_row|procedure_\w+)\b/i', $source));
}
echo "PASS class loading and database boundaries\n";
