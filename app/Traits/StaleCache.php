<?php

namespace App\Traits;

use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Support\Carbon;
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
     * Cache the result of a callback with stale-while-revalidate on natural expiry,
     * falling back to a long-lived stale copy when the callback fails or returns null (API/DB outage),
     * and falling back to $default when no stale copy exists yet (cold start).
     *
     * By default any response with an error key is treated as a failure.
     * - Pass $is_valid to accept specific errors that are real answers from the API (e.g. a profile that doesn't exist),
     *  so they are cached and replace the stale copy instead of being hidden by it.
     */
    public function rememberWithFallback(string $key, $ttl, callable $callback, $default = [], ?callable $is_valid = null)
    {
        $is_valid ??= fn ($value) => !array_key_exists('error', (array) $value);
        $ttl = (int) $ttl;
        $stale_key = 'stale_'.$key;

        $cached = $this->cache->get($key);

        if ($this->isWrappedEntry($cached)) {
            $cached_value = $cached['value'];
            $fresh_until = (int) $cached['fresh_until'];

            if ($is_valid($cached_value)) {
                if (Carbon::now()->getTimestamp() < $fresh_until) {
                    return $cached_value;
                }

                if ($ttl > 0) {
                    $this->scheduleDeferredRefresh($key, $stale_key, $ttl, $fresh_until, $cached_value, $callback, $is_valid);

                    return $cached_value;
                }
            }
        } elseif ($cached !== null && $is_valid($cached)) {
            return $cached;
        }

        [$value, $exception] = $this->invokeCallback($callback);

        // If the callback returned a valid response, cache it in primary (with fresh_until) and long-term stale store
        if ($value !== null && $is_valid($value)) {
            if ($ttl > 0) {
                $this->cache->put($key, $this->wrapEntry($value, $ttl), $this->primaryTtl($ttl));
            }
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

        // When falling back to stale data, set a shorter-lived backoff window to prevent hammering the API on subsequent requests
        if ($stale !== null) {
            $backoff = (int) ($ttl / 2);
            if ($backoff > 0) {
                $this->cache->put($key, $this->wrapEntry($stale, $backoff), $this->primaryTtl($backoff));
            }

            return $stale;
        }

        return $default;
    }

    /**
     * Schedule a locked background refresh via Laravel's defer() after sending the response.
     */
    protected function scheduleDeferredRefresh(
        string $key,
        string $stale_key,
        int $ttl,
        int $seen_fresh_until,
        mixed $stale_value,
        callable $callback,
        callable $is_valid
    ): void {
        $refresh = function () use ($key, $stale_key, $ttl, $seen_fresh_until, $stale_value, $callback, $is_valid): void {
            $run = function () use ($key, $stale_key, $ttl, $seen_fresh_until, $stale_value, $callback, $is_valid): void {
                $current = $this->cache->get($key);
                if ($this->isWrappedEntry($current) && (int) $current['fresh_until'] !== $seen_fresh_until) {
                    return;
                }

                [$value, $exception] = $this->invokeCallback($callback);

                if ($value !== null && $is_valid($value)) {
                    $this->cache->put($key, $this->wrapEntry($value, $ttl), $this->primaryTtl($ttl));
                    $this->cache->put($stale_key, $value, config('cache.stale_ttl'));

                    return;
                }

                Log::warning(sprintf(
                    'StaleCache: falling back to stale data for cache key [%s]%s',
                    $key,
                    $exception !== null ? ' after exception: '.$exception->getMessage() : ' after a null or error API response'
                ));

                $backoff = (int) ($ttl / 2);
                if ($backoff > 0) {
                    $this->cache->put($key, $this->wrapEntry($stale_value, $backoff), $this->primaryTtl($backoff));
                }
            };

            $store = $this->cache->getStore();
            if ($store instanceof LockProvider) {
                $store->lock('stale_cache_lock_'.$key, 30)->get($run);
            } else {
                $run();
            }
        };

        defer($refresh, 'stale-cache:'.$key);
    }

    /**
     * Invoke the data-fetching callback, capturing any thrown exception.
     *
     * @return array{0: mixed, 1: Throwable|null}
     */
    protected function invokeCallback(callable $callback): array
    {
        try {
            return [$callback(), null];
        } catch (Throwable $e) {
            return [null, $e];
        }
    }

    /**
     * Determine whether a cached value is a stale-while-revalidate wrapper entry.
     */
    protected function isWrappedEntry(mixed $cached): bool
    {
        return is_array($cached)
            && ($cached['__swr'] ?? false) === true
            && array_key_exists('value', $cached)
            && array_key_exists('fresh_until', $cached);
    }

    /**
     * Wrap a cached value with its freshness expiration timestamp.
     *
     * @return array{__swr: true, value: mixed, fresh_until: int}
     */
    protected function wrapEntry(mixed $value, int $fresh_ttl): array
    {
        return [
            '__swr' => true,
            'value' => $value,
            'fresh_until' => Carbon::now()->getTimestamp() + $fresh_ttl,
        ];
    }

    /**
     * Compute the storage TTL for the primary key so it survives through the stale window for SWR.
     */
    protected function primaryTtl(int $fresh_ttl): int
    {
        return max($fresh_ttl, (int) config('cache.stale_ttl'));
    }
}
