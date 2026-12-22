<?php
declare(strict_types=1);

final class ServiceFormInput
{
    /** Read one POST string, preserving password whitespace. Missing fields are empty and oversized or non-string values raise 422. */
    public static function read_form_field(string $field_name, int $maximum_bytes = 1024): string
    {
        $value = $_POST[$field_name] ?? '';
        if (!is_string($value) || strlen($value) > $maximum_bytes) {
            throw new Problem('invalid_input', 422);
        }
        return $field_name === 'password' ? $value : trim($value);
    }

    /** Return the submitted decimal service ID or raise 422 before any service lookup. */
    public static function read_service_id(): string
    {
        $service_id = self::read_form_field('service_id');
        if (!ServiceId::is_valid_service_id($service_id)) {
            throw new Problem('invalid_id', 422);
        }
        return $service_id;
    }

    /** Return the submitted allowlist after checking each address or CIDR. Invalid input raises 422. */
    public static function read_allowed_networks(): string
    {
        $allowed_networks = self::read_form_field('allowed_networks', 4096);
        NetworkAllowlist::parse_networks($allowed_networks);
        return $allowed_networks;
    }
}
