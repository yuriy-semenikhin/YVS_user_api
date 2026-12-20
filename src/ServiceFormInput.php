<?php
declare(strict_types=1);

final class ServiceFormInput
{
    public static function field(string $name, int $maximum_length=1024): string
    {
        $value = $_POST[$name] ?? '';
        if (!is_string($value) || strlen($value)>$maximum_length) {
            throw new Problem('invalid_input',422);
        }
        return $name==='password' ? $value : trim($value);
    }

    public static function service_id(): string
    {
        $service_id = self::field('id');
        if (!preg_match('/^[1-9][0-9]{0,17}$/D',$service_id)) {
            throw new Problem('invalid_id',422);
        }
        return $service_id;
    }

    public static function networks(): string
    {
        $networks = self::field('networks',4096);
        NetworkAllowlist::parse_networks($networks);
        return $networks;
    }
}
