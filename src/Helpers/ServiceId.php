<?php
declare(strict_types=1);

final class ServiceId
{
    /** Accept a positive decimal ID of up to 18 digits without leading zeros. Each caller chooses its error. */
    public static function is_valid_service_id(string $service_id): bool
    {
        return preg_match('/^[1-9][0-9]{0,17}$/D', $service_id) === 1;
    }
}
