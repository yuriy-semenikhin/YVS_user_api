<?php
declare(strict_types=1);

final class FormSession
{
    /** Keep test cookies separate. Only the local test server can use HTTP. */
    public static function start(bool $testing): void
    {
        session_name($testing ? 'YVSTest' : '__Host-YVS');
        session_start([
            'use_strict_mode' => true,
            'cookie_secure' => !$testing,
            'cookie_httponly' => true,
            'cookie_samesite' => 'Strict',
            'cookie_path' => '/',
            'use_only_cookies' => true,
        ]);
        $_SESSION['csrf_token'] ??= RandomToken::generate();
    }

    /** Reject a stale form before any action, including login and logout. */
    public static function require_valid_submission(): void
    {
        if (!hash_equals($_SESSION['csrf_token'], ServiceFormInput::read_form_field('csrf_token'))) {
            throw new Problem('invalid_form', 403);
        }
    }
}
