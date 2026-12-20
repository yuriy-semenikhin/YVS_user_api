<?php
declare(strict_types=1);

final class JsonResponse
{
    public static function send(array|string $payload, ?string $replacement_token): void
    {
        header('Content-Type: application/json');
        if ($replacement_token !== null) {
            if (is_string($payload)) {
                $payload = json_decode($payload, true, 8, JSON_THROW_ON_ERROR);
            }
            $payload['new_token'] = $replacement_token;
        }
        echo is_string($payload) ? $payload : json_encode($payload, JSON_THROW_ON_ERROR);
    }
}
