<?php
declare(strict_types=1);

final class ServicePage
{
    /** Only callers that successfully issued a token may display it once. */
    public static function token_notice(string $service_id, string $service_token): string
    {
        return "Service ID $service_id — save this token now: $service_token";
    }

    /** Allow only the confirmation script carrying this response's nonce. */
    public static function send_security_policy(string $nonce): void
    {
        header("Content-Security-Policy: default-src 'none'; script-src 'nonce-$nonce'; style-src 'unsafe-inline'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
    }

    /** Display prepared data without reading request, session or database state. */
    public static function render(
        string $path,
        string $notice,
        bool $administrator_logged_in,
        array $services,
        string $csrf_token,
        string $nonce
    ): void {
        require __DIR__.'/../../templates/page.php';
    }
}
