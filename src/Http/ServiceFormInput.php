<?php
declare(strict_types=1);

final class ServiceFormInput
{
    public static function field(string $field_name, int $maximum_bytes = 1024): string
    {
        $value = $_POST[$field_name] ?? '';
        if (!is_string($value) || strlen($value) > $maximum_bytes) {
            throw new Problem('invalid_input', 422);
        }
        return $field_name === 'password' ? $value : trim($value);
    }

    public static function service_id(): string
    {
        $service_id = self::field('service_id');
        if (!preg_match('/^[1-9][0-9]{0,17}$/D', $service_id)) {
            throw new Problem('invalid_id', 422);
        }
        return $service_id;
    }

    public static function allowed_networks(): string
    {
        $allowed_networks = self::field('allowed_networks', 4096);
        NetworkAllowlist::parse_networks($allowed_networks);
        return $allowed_networks;
    }
}
