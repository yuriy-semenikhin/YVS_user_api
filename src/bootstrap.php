<?php
declare(strict_types=1);

// Only load application classes. Historical examples and local settings stay outside this map.
$application_classes = [
    'ApiRouter' => 'Controllers/ApiRouter.php',
    'ServiceFormController' => 'Controllers/ServiceFormController.php',
    'AdministratorSession' => 'Services/AdministratorSession.php',
    'ServiceAdministration' => 'Services/ServiceAdministration.php',
    'ServiceAuthentication' => 'Services/ServiceAuthentication.php',
    'ServiceRegistration' => 'Services/ServiceRegistration.php',
    'ServiceTokenRecovery' => 'Services/ServiceTokenRecovery.php',
    'UserLogin' => 'Services/UserLogin.php',
    'UserRegistration' => 'Services/UserRegistration.php',
    'UserSessions' => 'Services/UserSessions.php',
    'FormSession' => 'Security/FormSession.php',
    'PasswordPolicy' => 'Security/PasswordPolicy.php',
    'ServiceToken' => 'Security/ServiceToken.php',
    'RequestRateLimiter' => 'Security/RequestRateLimiter.php',
    'NetworkAllowlist' => 'Security/NetworkAllowlist.php',
    'RandomToken' => 'Security/RandomToken.php',
    'ServiceId' => 'Helpers/ServiceId.php',
    'RecoveryEmail' => 'Helpers/RecoveryEmail.php',
    'ApiRequest' => 'Http/ApiRequest.php',
    'ServiceFormInput' => 'Http/ServiceFormInput.php',
    'ServicePage' => 'Http/ServicePage.php',
    'JsonResponse' => 'Http/JsonResponse.php',
    'Problem' => 'Http/Problem.php',
    'DB_class' => 'Database/DB_class.php',
    'UserModel' => 'Models/UserModel.php',
    'SessionModel' => 'Models/SessionModel.php',
    'RateLimitModel' => 'Models/RateLimitModel.php',
    'AdministratorModel' => 'Models/AdministratorModel.php',
    'ServiceAccessModel' => 'Models/ServiceAccessModel.php',
    'RecoveryModel' => 'Models/RecoveryModel.php',
    'ServiceRequestModel' => 'Models/ServiceRequestModel.php',
    'ServiceAdministrationModel' => 'Models/ServiceAdministrationModel.php',
];

spl_autoload_register(static function (string $class_name) use ($application_classes): void {
    if (isset($application_classes[$class_name])) {
        require_once __DIR__ . '/' . $application_classes[$class_name];
    }
});
