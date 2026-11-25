<?php

namespace App\Traits;

use Illuminate\Support\Facades\Log;
use Throwable;

trait StaleCache
{
    /**
     * Resolve the cache TTL for an area, honoring cache.ttl = 0 as a global cache disable.
     */
    protected function cacheTtl(string $area): int
    {
        $global_ttl = (int) config('cache.ttl', 600);

        if ($global_ttl === 0) {
            return 0;
        }

        $area_ttl = config('cache.ttls.'.$area);

        return $area_ttl !== null ? (int) $area_ttl : $global_ttl;
    }

    /**
     * Cache the result of a callback, falling back to a long-lived stale copy when the callback fails or returns null (API/DB outage),
     *  and falling back to $default when no stale copy exists yet (cold start).
     *
     * By default any response with an error key is treated as a failure.
     * - Pass $is_valid to accept specific errors that are real answers from the API (e.g. a profile that doesn't exist),
     *  so they are cached and replace the stale copy instead of being hidden by it.
     */
    public function rememberWithFallback(string $key, $ttl, callable $callback, $default = [], ?callable $is_valid = null)
    {
        $is_valid ??= fn ($value) => !array_key_exists('error', (array)$value);

        $cached = $this->cache->get($key);

        // If found in cache and valid, return it
        if ($cached !== null && $is_valid($cached)) {
            return $cached;
        }

        $stale_key = 'stale_'.$key;
        $exception = null;

        // If not found in cache, call the callback to get a fresh response
        try {
            $value = $callback();
        } catch (Throwable $e) {
            $exception = $e;
            $value = null;
        }

        // If the callback returned a valid response, cache it short and long-term then return it
        if ($value !== null && $is_valid($value)) {
            $this->cache->put($key, $value, $ttl);
            $this->cache->put($stale_key, $value, config('cache.stale_ttl'));

            return $value;
        }

        // If the callback returns null or an error, check the stale copy if it exists
        $stale = $this->cache->get($stale_key);

        Log::warning(sprintf(
            'StaleCache: falling back to %s for cache key [%s]%s',
            $stale !== null ? 'stale data' : 'default (no stale data available)',
            $key,
            $exception !== null ? ' after exception: '.$exception->getMessage() : ' after a null or error API response'
        ));

        // When falling back to stale data, set a shorter-lived backoff cache key to prevent hammering the API on subsequent requests
        if ($stale !== null) {
            $backoff = (int) ($ttl / 2);
            if ($backoff > 0) {
                $this->cache->put($key, $stale, $backoff);
            }

            return $stale;
        }

        return $default;
    }
}
