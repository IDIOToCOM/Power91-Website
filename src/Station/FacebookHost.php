<?php

namespace App\Station;

final class FacebookHost
{
    public static function isMediaHost(?string $host): bool
    {
        $host = strtolower(trim((string) $host));

        return self::matches($host, 'facebook.com') || self::matches($host, 'fbcdn.net');
    }

    public static function isPageHost(?string $host): bool
    {
        $host = strtolower(trim((string) $host));

        return self::matches($host, 'facebook.com') || 'fb.watch' === $host;
    }

    public static function isHttpsFacebookUrl(string $url): bool
    {
        if (!str_starts_with($url, 'https://')) {
            return false;
        }

        return self::isPageHost(parse_url($url, \PHP_URL_HOST));
    }

    private static function matches(string $host, string $root): bool
    {
        return $host === $root || str_ends_with($host, '.'.$root);
    }
}
