<?php
declare(strict_types=1);

final class RateLimitModel
{
    public function __construct(private DB_class $database) {}

    /** Delete up to 20 stale records, record this bucket’s attempt and return whether its type allows it. */
    public function record_rate_limit_attempt(string $attempt_bucket_hash, string $attempt_type): array
    {
        return $this->database->fetch_procedure_row(
            'procedure_record_rate_limit_attempt', $attempt_bucket_hash, $attempt_type
        );
    }
}
