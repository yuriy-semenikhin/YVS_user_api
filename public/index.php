<?php
declare(strict_types=1);
ini_set('display_errors', '0');
require __DIR__.'/../src/bootstrap.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'none'");
header('X-Content-Type-Options: nosniff');
$path = explode('?', $_SERVER['REQUEST_URI'])[0];
$is_api_request = str_starts_with($path, '/api/');
$authentication = null;
try {
    if (is_file(__DIR__.'/../config/install.php')) {
        throw new Problem('setup_incomplete', 503);
    }
    $configuration = require __DIR__.'/../config/local.php';
    $testing = PHP_SAPI === 'cli-server' && isset($configuration['test_mailbox']) && $_SERVER['REMOTE_ADDR'] === '127.0.0.1';
    if (!$testing && !in_array($_SERVER['HTTPS'] ?? '', ['on','1'], true)) {
        throw new Problem('https_required', 403);
    }
    $database = new DB_class($configuration['connection']);
    $limiter = new RequestRateLimiter(new RateLimitModel($database), $_SERVER['REMOTE_ADDR']);
    $encryption_key = $configuration['encryption_key'];
    if ($is_api_request) {
        $authentication = new ServiceAuthentication(new ServiceAccessModel($database), $encryption_key);
        $users = new UserModel($database);
        $sessions = new UserSessions(new SessionModel($database));
        $router = new ApiRouter(
            $authentication,
            new UserRegistration($users),
            new UserLogin($users, $sessions),
            $sessions,
            $limiter
        );
        $response = $router->dispatch_api_request($path);
        JsonResponse::send_json_response($response, $authentication->new_token);
    } else {
        $recovery_mailer = new RecoveryEmail($configuration['origin'], $testing ? $configuration['test_mailbox'] : null);
        $controller = new ServiceFormController(
            new ServiceAdministration(new ServiceAdministrationModel($database), $encryption_key),
            new AdministratorSession(new AdministratorModel($database), $limiter),
            new ServiceRegistration(new ServiceRequestModel($database), $limiter),
            new ServiceTokenRecovery(new RecoveryModel($database), $limiter, $encryption_key, $recovery_mailer)
        );
        $controller->handle_request($path, $_SERVER['REQUEST_METHOD'], $testing);
    }
} catch (Throwable $exception) {
    $known = $exception instanceof Problem;
    http_response_code($known ? $exception->getCode() : 500);
    $status = $known ? $exception->getMessage() : 'server_error';
    if ($is_api_request) {
        JsonResponse::send_json_response(['status'=>$status], $authentication?->new_token);
    } else {
        header('Content-Type: text/plain');
        echo $status;
    }
}
