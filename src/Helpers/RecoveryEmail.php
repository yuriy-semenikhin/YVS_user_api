<?php
declare(strict_types=1);

final class RecoveryEmail
{
    public function __construct(private string $origin, private ?string $test_mailbox) {}

    public function send_confirmation_link(string $email, string $service_id, string $code): void
    {
        $link = $this->origin . "/confirm#$service_id:$code";
        $message = "Confirm token replacement for service $service_id within 15 minutes:\n$link\nIgnore this message if you did not request it.";
        if ($this->test_mailbox !== null) {
            file_put_contents($this->test_mailbox, $message);
        } elseif (!mail($email, 'Confirm service token replacement', $message)) {
            throw new Problem('mail_unavailable', 503);
        }
    }
}
