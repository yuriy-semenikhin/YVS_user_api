<?php
declare(strict_types=1);

final class RandomToken
{
    public static function generate(): string
    {
        return bin2hex(random_bytes(32));
    }
}
