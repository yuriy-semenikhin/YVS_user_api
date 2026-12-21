<?php
declare(strict_types=1);

final class JsonResponse
{
    public static function send(array|string $payload, ?string $new_token): void
    {
        header('Content-Type: application/json');
        if ($new_token !== null) {
            if (is_string($payload)) {
                $payload = json_decode($payload, true, 8, JSON_THROW_ON_ERROR);
            }
            $payload['new_token'] = $new_token;
        }
        echo is_string($payload) ? $payload : json_encode($payload, JSON_THROW_ON_ERROR);
    }
}
