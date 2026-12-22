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

    /** Validate the route before authenticating. Rotation may also accompany a later error. */
    public function dispatch_api_request(string $path): array|string
    {
        $is_session_count = (bool) preg_match(
            '~^/api/v1/users/(?P<user_id>[a-f0-9]{32})/sessions/count$~D',
            $path,
            $route_parameters
        );
        if (!$is_session_count && !in_array($path, ['/api/v1/users', '/api/v1/sessions', '/api/v1/sessions/check'], true)) {
            throw new Problem('not_found', 404);
        }
        if ($_SERVER['REQUEST_METHOD'] !== ($is_session_count ? 'GET' : 'POST')) {
            throw new Problem('method_not_allowed', 405);
        }
        $service_id = $this->authentication->authenticate_and_rotate_if_due(
            $_SERVER['HTTP_X_SERVICE_ID'] ?? '', $_SERVER['HTTP_AUTHORIZATION'] ?? '', $_SERVER['REMOTE_ADDR']
        );
        if ($is_session_count) {
            return $this->sessions->count_active_user_sessions($service_id, $route_parameters['user_id']);
        }

        $request = ApiRequest::read_json_body();
        if ($path === '/api/v1/sessions/check') {
            return $this->sessions->refresh_active_user_session_and_clean_up_expired_sessions_if_due(
                $service_id, $request->read_user_id('authentication_required'), $request->session_id()
            );
        }

        $this->limiter->enforce_attempt_limit('password', $service_id);
        if ($path === '/api/v1/users') {
            $registration_payload = $this->registration->register_user($service_id, $request->read_password());
            http_response_code(201);
            return $registration_payload;
        }
        return $this->login->authenticate_user_clean_up_expired_sessions_if_due_and_create_session(
            $service_id, $request->read_user_id('invalid_credentials'), $request->read_password()
        );
    }
}
