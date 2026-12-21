<?php
declare(strict_types=1);

final class ServiceFormController
{
    public function __construct(
        private ServiceAdministration $services,
        private AdministratorSession $administrator,
        private ServiceRegistration $registration,
        private ServiceTokenRecovery $recovery
    ) {}

    /** Handle one validated route. Complete all writes before preparing the page. */
    public function handle_request(string $path, string $method, bool $testing): void
    {
        if (!in_array($path, ['/', '/admin', '/recover', '/confirm'], true)) {
            throw new Problem('not_found', 404);
        }
        if (!in_array($method, ['GET', 'POST'], true)) {
            throw new Problem('method_not_allowed', 405);
        }

        FormSession::start($testing);
        if ($method === 'POST') {
            FormSession::require_valid_submission();
        }

        $notice = '';
        $administrator_logged_in = false;
        $services = [];
        if ($path === '/admin') {
            $page = $this->handle_administrator_request($method);
            if ($page === null) {
                return;
            }
            $notice = $page['notice'];
            $administrator_logged_in = $page['authenticated'];
            $services = $page['services'];
        } elseif ($method === 'POST') {
            $notice = $this->submit_public_form($path);
        }

        $nonce = RandomToken::generate();
        ServicePage::send_security_policy($nonce);
        ServicePage::render($path, $notice, $administrator_logged_in, $services, $_SESSION['csrf'], $nonce);
    }

    /** Return the authorized page data, or end the request with a logout redirect. */
    private function handle_administrator_request(string $method): ?array
    {
        $notice = '';
        $administrator_logged_in = $this->administrator->refresh_if_active();
        if ($method === 'POST') {
            $action = ServiceFormInput::field('action');
            if ($action === 'logout') {
                $this->administrator->log_out();
                header('Location: /admin', true, 303);
                return null;
            }
            if ($administrator_logged_in) {
                $notice = $this->change_service($action, ServiceFormInput::service_id());
            } else {
                $this->administrator->log_in(
                    ServiceFormInput::field('login', 80),
                    ServiceFormInput::field('password')
                );
                $administrator_logged_in = true;
            }
        }
        return [
            'authenticated' => $administrator_logged_in,
            'notice' => $notice,
            'services' => $administrator_logged_in ? $this->services->list_services() : [],
        ];
    }

    /** Dispatch an authenticated change. Only token-issuing operations return a secret. */
    private function change_service(string $action, string $service_id): string
    {
        switch ($action) {
            case 'approve':
                $token = $this->services->approve_service_request($service_id);
                break;
            case 'enable':
                $token = $this->services->enable_service($service_id);
                break;
            case 'reset':
                $token = $this->services->reset_service_token($service_id);
                break;
            case 'reject':
                $this->services->reject_service_request($service_id);
                return 'Service updated.';
            case 'disable':
                $this->services->disable_service($service_id);
                return 'Service updated.';
            case 'networks':
                $this->services->set_service_allowed_networks($service_id, ServiceFormInput::networks());
                return 'Service updated.';
            default:
                throw new Problem('invalid_action', 400);
        }
        return ServicePage::token_notice($service_id, $token);
    }

    /** Keep the recovery notice identical for unknown accounts and wrong passwords. */
    private function submit_public_form(string $path): string
    {
        switch ($path) {
            case '/':
                $this->registration->submit_service_request(
                    ServiceFormInput::field('name', 120),
                    ServiceFormInput::field('email', 254),
                    ServiceFormInput::field('password'),
                    ServiceFormInput::networks()
                );
                return 'New requests are pending administrator approval.';
            case '/recover':
                $this->recovery->request_confirmation(ServiceFormInput::service_id(), ServiceFormInput::field('password'));
                return 'If the details match, check your registered email.';
            case '/confirm':
                $service_id = ServiceFormInput::service_id();
                $token = $this->recovery->confirm_replacement($service_id, ServiceFormInput::field('code'));
                return ServicePage::token_notice($service_id, $token);
            default:
                throw new Problem('not_found', 404);
        }
    }
}
