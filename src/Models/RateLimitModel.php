<?php
declare(strict_types=1);

final class RateLimitModel
{
    public function __construct(private DB_class $database) {}

    /** Record one attempt and return whether the bucket is still within its limit. */
    public function record_rate_limit_attempt(string $attempt_bucket_hash, int $maximum_attempts): array
    {
        return $this->database->fetch_procedure_row(
            'procedure_record_rate_limit_attempt', $attempt_bucket_hash, $maximum_attempts
        );
    }
}
