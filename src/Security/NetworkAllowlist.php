<?php
declare(strict_types=1);

final class NetworkAllowlist
{
    public static function allows_client_address(string $allowed_networks, string $client_address): bool
    {
        if (trim($allowed_networks) === '') {
            return true;
        }
        $matches_network = false;
        $packed_client = inet_pton($client_address);
        foreach (self::parse_networks($allowed_networks) as [$packed_network, $prefix_length]) {
            if ($packed_client === false || strlen($packed_network) !== strlen($packed_client)) {
                continue;
            }
            $whole_bytes = intdiv((int)$prefix_length, 8);
            $remaining_bits = (int)$prefix_length % 8;
            if (substr($packed_network, 0, $whole_bytes) === substr($packed_client, 0, $whole_bytes)
                && (!$remaining_bits || ((ord($packed_network[$whole_bytes]) ^ ord($packed_client[$whole_bytes])) >> (8-$remaining_bits)) === 0)) {
                $matches_network = true;
            }
        }
        return $matches_network;
    }

    public static function parse_networks(string $allowed_networks): array
    {
        if (trim($allowed_networks) === '') {
            return [];
        }
        $networks = [];
        foreach (preg_split('/[\s,]+/', trim($allowed_networks)) as $entry) {
            [$network_address, $prefix_length] = array_pad(explode('/', $entry, 2), 2, null);
            $packed_network = inet_pton($network_address);
            $prefix_length ??= (string)(strlen((string)$packed_network) * 8);
            if (!$packed_network || !preg_match('/^[0-9]{1,3}$/D', $prefix_length) || (int)$prefix_length > strlen($packed_network)*8) {
                throw new Problem('invalid_network', 422);
            }
            $networks[] = [$packed_network, (int)$prefix_length];
        }
        return $networks;
    }
}
