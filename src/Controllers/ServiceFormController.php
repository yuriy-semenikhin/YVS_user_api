<?php
declare(strict_types=1);

final class ServiceFormController
{
    public function __construct(
        private ServiceAdministration $service_administration,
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
            $administrator_logged_in = $page['administrator_logged_in'];
            $services = $page['services'];
        } elseif ($method === 'POST') {
            $notice = $this->submit_public_form($path);
        }

        $nonce = RandomToken::generate();
        ServicePage::send_security_policy($nonce);
        ServicePage::render($path, $notice, $administrator_logged_in, $services, $_SESSION['csrf_token'], $nonce);
    }

    /** Return the authorized page data, or end the request with a logout or expired-action redirect. */
    private function handle_administrator_request(string $method): ?array
    {
        $notice = '';
        $administrator_logged_in = $this->administrator->refresh_if_active();
        if ($method === 'POST') {
            $action = ServiceFormInput::read_form_field('action');
            // Expired service actions carry no login credentials and must not consume an attempt.
            if ($action === 'logout' || (!$administrator_logged_in && $action !== '')) {
                if ($action === 'logout') {
                    $this->administrator->log_out();
                }
                header('Location: /admin', true, 303);
                return null;
            }
            if ($administrator_logged_in) {
                $notice = $this->change_service($action, ServiceFormInput::read_service_id());
            } else {
                $this->administrator->log_in(
                    ServiceFormInput::read_form_field('administrator_login', 80),
                    ServiceFormInput::read_form_field('password')
                );
                $administrator_logged_in = true;
            }
        }
        return [
            'administrator_logged_in' => $administrator_logged_in,
            'notice' => $notice,
            'services' => $administrator_logged_in ? $this->service_administration->list_service_requests_and_accounts() : [],
        ];
    }

    /** Dispatch an authenticated change. Only token-issuing operations return a secret. */
    private function change_service(string $action, string $service_id): string
    {
        switch ($action) {
            case 'approve':
                $service_token = $this->service_administration->approve_service_request($service_id);
                break;
            case 'enable':
                $service_token = $this->service_administration->enable_service($service_id);
                break;
            case 'reset':
                $service_token = $this->service_administration->reset_service_token($service_id);
                break;
            case 'reject':
                $this->service_administration->reject_service_request($service_id);
                return 'Service updated.';
            case 'disable':
                $this->service_administration->disable_service($service_id);
                return 'Service updated.';
            case 'networks':
                $this->service_administration->set_service_allowed_networks($service_id, ServiceFormInput::read_allowed_networks());
                return 'Service updated.';
            default:
                throw new Problem('invalid_action', 400);
        }
        return ServicePage::token_notice($service_id, $service_token);
    }

    /** Keep the recovery notice identical for unknown accounts and wrong passwords. */
    private function submit_public_form(string $path): string
    {
        switch ($path) {
            case '/':
                $this->registration->submit_service_request(
                    ServiceFormInput::read_form_field('service_name', 120),
                    ServiceFormInput::read_form_field('recovery_email', 254),
                    ServiceFormInput::read_form_field('password'),
                    ServiceFormInput::read_allowed_networks()
                );
                return 'New requests are pending administrator approval.';
            case '/recover':
                $this->recovery->request_confirmation(ServiceFormInput::read_service_id(), ServiceFormInput::read_form_field('password'));
                return 'If the details match, check your registered email.';
            case '/confirm':
                $service_id = ServiceFormInput::read_service_id();
                $service_token = $this->recovery->confirm_replacement($service_id, ServiceFormInput::read_form_field('recovery_code'));
                return ServicePage::token_notice($service_id, $service_token);
            default:
                throw new Problem('not_found', 404);
        }
    }
}
