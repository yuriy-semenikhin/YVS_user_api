<?php
declare(strict_types=1);

final class RequestRateLimiter
{
    public function __construct(private RateLimitModel $model, private string $client_address) {}

    /** Record an attempt for this scope and client. Reject over-limit requests before further work. */
    public function enforce_attempt_limit(string $attempt_type, ?string $service_id = null): void
    {
        $scope = $service_id === null ? $attempt_type : "$attempt_type:$service_id";
        $attempt_bucket_hash = hash('sha256', $scope . ':' . $this->client_address);
        $attempt = $this->model->record_rate_limit_attempt(
            $attempt_bucket_hash, $attempt_type
        );
        if (!$attempt['allowed']) {
            throw new Problem('rate_limited', 429);
        }
    }
}
