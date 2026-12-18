<?php

namespace App\Support;

use Illuminate\Support\Str;

class Url
{
    private const BARE_DOMAIN_PATTERN = '/^[A-Za-z0-9.-]+\.[A-Za-z]{2,}(?:[\/?#]|$)/';

    /**
     * Resolve a local or bare-domain URL against a base URL, or relativize it when
     * the base URL and link belong to the current site.
     */
    public static function qualify(string $url, string $baseUrl = '', ?string $appUrl = null): string
    {
        if (Str::startsWith($url, '#')) {
            return $url;
        }

        $appHost = self::host(self::parseHostUrl($appUrl ?? (string) config('app.url')));
        $baseHost = self::host(self::parseHostUrl($baseUrl));
        $urlParts = self::parseHostUrl($url);

        if ($appHost !== null && $baseHost === $appHost) {
            if ($urlParts === null || self::host($urlParts) !== $appHost) {
                return $url;
            }

            $path = $urlParts['path'] ?? '/';
            $query = isset($urlParts['query']) ? '?'.$urlParts['query'] : '';
            $fragment = isset($urlParts['fragment']) ? '#'.$urlParts['fragment'] : '';

            return $path.$query.$fragment;
        }

        if (Str::startsWith($url, '//') || parse_url($url, PHP_URL_SCHEME) !== null) {
            return $url;
        }

        if ($urlParts !== null) {
            return 'https://'.$url;
        }

        if ($baseUrl === '') {
            return $url;
        }

        return rtrim(self::ensureScheme($baseUrl), '/').'/'.ltrim($url, '/');
    }

    /**
     * Parse a URL into components only when it carries a host (scheme, protocol-relative, or bare domain).
     *
     * @return array<string, mixed>|null
     */
    protected static function parseHostUrl(string $url): ?array
    {
        if ($url === '' || Str::startsWith($url, '#')) {
            return null;
        }

        $hasSchemeOrSlashes = Str::startsWith($url, '//') || parse_url($url, PHP_URL_SCHEME) !== null;
        if (!$hasSchemeOrSlashes && preg_match(self::BARE_DOMAIN_PATTERN, $url) !== 1) {
            return null;
        }

        $parts = parse_url(self::ensureScheme($url));

        return is_array($parts) && !empty($parts['host']) ? $parts : null;
    }

    /**
     * Extract a lowercase host without a leading "www." prefix.
     *
     * @param  array<string, mixed>|null  $parts
     */
    protected static function host(?array $parts): ?string
    {
        if (empty($parts['host']) || !is_string($parts['host'])) {
            return null;
        }

        $host = strtolower($parts['host']);

        return Str::startsWith($host, 'www.') ? substr($host, 4) : $host;
    }

    /**
     * Prefix a URL with https when it has no scheme.
     */
    protected static function ensureScheme(string $url): string
    {
        if (parse_url($url, PHP_URL_SCHEME) !== null) {
            return $url;
        }

        return Str::startsWith($url, '//') ? 'https:'.$url : 'https://'.$url;
    }
}
