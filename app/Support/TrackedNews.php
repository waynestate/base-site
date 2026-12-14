<?php

namespace App\Support;

use App\Services\ApiCallCounter;
use Waynestate\Api\News;

class TrackedNews extends News
{
    public function __construct(protected ApiCallCounter $counter, array $config = [])
    {
        if (empty($config)) {
            $cache = getenv('NEWS_API_CACHE');
            $config = [
                'key' => getenv('NEWS_API_KEY') ?: '',
                'cache' => self::resolveCacheDir($cache === false ? '' : (string) $cache),
                'endpoint' => getenv('NEWS_API_ENDPOINT') ?: '',
            ];
        } elseif (isset($config['cache']) && is_string($config['cache'])) {
            $config['cache'] = self::resolveCacheDir($config['cache']);
        }

        parent::__construct($config);
    }

    /**
     * Normalize relative NEWS_API_CACHE paths (such as "../storage/app/newsapi/",
     * which assume public/ as CWD) into absolute paths inside the app directory
     * so CLI commands and web requests always share the same cache location.
     */
    public static function resolveCacheDir(?string $configured): string
    {
        $path = trim((string) $configured);
        if ($path === '') {
            return '';
        }

        if (str_starts_with($path, '/')) {
            return rtrim($path, '/').'/';
        }

        while (str_starts_with($path, '../')) {
            $path = substr($path, 3);
        }

        $path = ltrim($path, './');

        return rtrim(base_path($path), '/').'/';
    }

    public function request($method = '', $params = [])
    {
        $this->counter->increment();

        return parent::request($method, $params);
    }
}
