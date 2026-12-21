<?php
declare(strict_types=1);

final class NetworkAllowlist
{
    public static function allows_client_address(string $allowed_networks, string $client_address): bool
    {
        if (trim($allowed_networks) === '') {
            return true;
        }
        $packed_client = inet_pton($client_address);
        if ($packed_client === false) {
            return false;
        }
        foreach (self::parse_networks($allowed_networks) as [$packed_network, $prefix_length]) {
            if (strlen($packed_network) !== strlen($packed_client)) {
                continue;
            }
            $whole_bytes = intdiv($prefix_length, 8);
            $remaining_bits = $prefix_length % 8;
            if (substr($packed_network, 0, $whole_bytes) !== substr($packed_client, 0, $whole_bytes)) {
                continue;
            }
            if ($remaining_bits === 0) {
                return true;
            }
            // Only the high bits of the final partial byte belong to the network.
            $host_bits = 8 - $remaining_bits;
            if ((ord($packed_network[$whole_bytes]) >> $host_bits) === (ord($packed_client[$whole_bytes]) >> $host_bits)) {
                return true;
            }
        }
        return false;
    }

    public static function parse_networks(string $allowed_networks): array
    {
        if (trim($allowed_networks) === '') {
            return [];
        }
        $network_ranges = [];
        foreach (preg_split('/[\s,]+/', trim($allowed_networks)) as $entry) {
            [$network_address, $prefix_length] = array_pad(explode('/', $entry, 2), 2, null);
            $packed_network = inet_pton($network_address);
            if ($packed_network === false) {
                throw new Problem('invalid_network', 422);
            }
            $address_bits = strlen($packed_network) * 8;
            $prefix_length ??= (string)$address_bits;
            if (!preg_match('/^[0-9]{1,3}$/D', $prefix_length) || (int)$prefix_length > $address_bits) {
                throw new Problem('invalid_network', 422);
            }
            $network_ranges[] = [$packed_network, (int)$prefix_length];
        }
        return $network_ranges;
    }
}
