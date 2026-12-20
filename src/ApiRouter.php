<?php
declare(strict_types=1);

final class ApiRouter
{
    public function __construct(
        private ServiceAuthentication $authentication,
        private UserRegistration $registration,
        private UserLogin $login,
        private UserSessions $sessions,
        private RequestRateLimiter $limiter
    ) {}

    public function dispatch(string $path): array|string
    {
        $count_route = preg_match('~^/api/v1/users/([a-f0-9]{32})/sessions/count$~D', $path, $parameters);
        if (!$count_route && !in_array($path, ['/api/v1/users','/api/v1/sessions','/api/v1/sessions/check'], true)) {
            throw new Problem('not_found', 404);
        }
        if ($_SERVER['REQUEST_METHOD'] !== ($count_route ? 'GET' : 'POST')) {
            throw new Problem('method_not_allowed', 405);
        }
        $service_id = $this->authentication->authenticate_and_rotate_if_due(
            $_SERVER['HTTP_X_SERVICE_ID'] ?? '', $_SERVER['HTTP_AUTHORIZATION'] ?? '', $_SERVER['REMOTE_ADDR']
        );
        if ($count_route) {
            return $this->sessions->count_active_sessions($service_id, $parameters[1]);
        }
        $request = ApiRequest::read_json_body();
        if ($path === '/api/v1/sessions/check') {
            return $this->sessions->refresh_active_session(
                $service_id, $request->user_id('authentication_required'), $request->session_id()
            );
        }
        $this->limiter->enforce_attempt_limit("password:$service_id", 60);
        if ($path === '/api/v1/users') {
            $result = $this->registration->register_user($service_id, $request->password());
            http_response_code(201);
            return $result;
        }
        return $this->login->authenticate_user($service_id, $request->user_id('invalid_credentials'), $request->password());
    }
}
