<?php
declare(strict_types=1);

final class RequestRateLimiter
{
    public function __construct(private RateLimitModel $model) {}

    public function enforce_attempt_limit(string $scope, int $maximum_attempts): void
    {
        $bucket_hash = hash('sha256', $scope . ':' . $_SERVER['REMOTE_ADDR']);
        $attempt = $this->model->record_rate_limit_attempt(
            $bucket_hash, $maximum_attempts
        );
        if (!$attempt['allowed']) {
            throw new Problem('rate_limited', 429);
        }
    }
}
