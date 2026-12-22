<?php
declare(strict_types=1);

final class RecoveryEmail
{
    public function __construct(private string $origin, private ?string $test_mailbox) {}

    /** Deliver the fragment link to the registered address or capture it in the local test mailbox. */
    public function send_confirmation_link(string $recovery_email, string $service_id, string $recovery_code, string $recovery_expires_at): void
    {
        $link = $this->origin . "/confirm#$service_id:$recovery_code";
        $message = "Confirm token replacement for service $service_id before $recovery_expires_at:\n$link\nIgnore this message if you did not request it.";
        if ($this->test_mailbox !== null) {
            file_put_contents($this->test_mailbox, $message);
        } elseif (!mail($recovery_email, 'Confirm service token replacement', $message)) {
            throw new Problem('mail_unavailable', 503);
        }
    }
}
