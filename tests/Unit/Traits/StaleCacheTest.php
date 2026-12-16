<?php

namespace Tests\Unit\Traits;

use App\Traits\StaleCache;
use Illuminate\Cache\Repository;
use Illuminate\Contracts\Cache\Store;
use Illuminate\Support\Carbon;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

final class StaleCacheTest extends TestCase
{
    private function subject(?Repository $cache = null): object
    {
        return new class ($cache ?? app(Repository::class)) {
            use StaleCache;

            public $cache;

            public function __construct(Repository $cache)
            {
                $this->cache = $cache;
            }

            public function resolveTtl(string $area): int
            {
                return $this->cacheTtl($area);
            }
        };
    }

    #[Test]
    public function callback_success_populates_primary_and_stale_cache(): void
    {
        $key = 'test-key-'.$this->faker->uuid();
        $value = ['data' => $this->faker->word()];

        $result = $this->subject()->rememberWithFallback($key, 60, function () use ($value) {
            return $value;
        });

        $this->assertEquals($value, $result);
        $this->assertEquals($value, app(Repository::class)->get($key)['value']);
        $this->assertEquals($value, app(Repository::class)->get('stale_'.$key));
    }

    #[Test]
    public function primary_cache_hit_does_not_invoke_callback(): void
    {
        $key = 'test-key-'.$this->faker->uuid();
        $value = ['data' => $this->faker->word()];

        app(Repository::class)->put($key, $value, 60);

        $invoked = false;

        $result = $this->subject()->rememberWithFallback($key, 60, function () use ($value, &$invoked) {
            $invoked = true;

            return $value;
        });

        $this->assertEquals($value, $result);
        $this->assertFalse($invoked);
    }

    #[Test]
    public function callback_throwing_falls_back_to_stale_data_and_logs(): void
    {
        $key = 'test-key-'.$this->faker->uuid();
        $stale_value = ['data' => $this->faker->word()];

        app(Repository::class)->put('stale_'.$key, $stale_value, 604800);

        Log::shouldReceive('warning')->once();

        $result = $this->subject()->rememberWithFallback($key, 60, function () {
            throw new RuntimeException('API is down');
        });

        $this->assertEquals($stale_value, $result);
    }

    #[Test]
    public function callback_returning_null_falls_back_to_stale_data_and_logs(): void
    {
        // This is the total-outage path: vendor Connector::sendRequest() swallows
        // failures and returns null rather than throwing.
        $key = 'test-key-'.$this->faker->uuid();
        $stale_value = ['data' => $this->faker->word()];

        app(Repository::class)->put('stale_'.$key, $stale_value, 604800);

        Log::shouldReceive('warning')->once();

        $result = $this->subject()->rememberWithFallback($key, 60, function () {
            return null;
        });

        $this->assertEquals($stale_value, $result);
    }

    #[Test]
    public function callback_throwing_with_no_stale_data_returns_default_and_logs(): void
    {
        $key = 'test-key-'.$this->faker->uuid();

        Log::shouldReceive('warning')->once();

        $result = $this->subject()->rememberWithFallback($key, 60, function () {
            throw new RuntimeException('API is down');
        });

        $this->assertEquals([], $result);
    }

    #[Test]
    public function callback_returning_null_with_no_stale_data_returns_custom_default_and_logs(): void
    {
        $key = 'test-key-'.$this->faker->uuid();
        $default = ['fallback' => true];

        Log::shouldReceive('warning')->once();

        $result = $this->subject()->rememberWithFallback($key, 60, function () {
            return null;
        }, $default);

        $this->assertEquals($default, $result);
    }

    #[Test]
    public function callback_returning_error_falls_back_to_stale_data_and_logs(): void
    {
        $key = 'test-key-'.$this->faker->uuid();
        $stale_value = ['data' => $this->faker->word()];

        app(Repository::class)->put('stale_'.$key, $stale_value, 604800);

        Log::shouldReceive('warning')->once();

        $result = $this->subject()->rememberWithFallback($key, 60, function () {
            return ['error' => ['status' => 500, 'message' => 'Internal Server Error']];
        });

        $this->assertEquals($stale_value, $result);
    }

    #[Test]
    public function callback_returning_error_with_no_stale_data_returns_default_and_logs(): void
    {
        $key = 'test-key-'.$this->faker->uuid();

        Log::shouldReceive('warning')->once();

        $result = $this->subject()->rememberWithFallback($key, 60, function () {
            return ['error' => ['status' => 500, 'message' => 'Internal Server Error']];
        });

        $this->assertEquals([], $result);
    }

    #[Test]
    public function primary_cache_hit_with_error_key_invokes_callback(): void
    {
        $key = 'test-key-'.$this->faker->uuid();
        $value = ['data' => $this->faker->word()];

        app(Repository::class)->put($key, ['error' => ['status' => 500]], 60);

        $invoked = false;

        $result = $this->subject()->rememberWithFallback($key, 60, function () use ($value, &$invoked) {
            $invoked = true;

            return $value;
        });

        $this->assertEquals($value, $result);
        $this->assertTrue($invoked);
    }

    #[Test]
    public function callback_returning_accepted_error_is_cached_and_replaces_stale_copy(): void
    {
        $key = 'test-key-'.$this->faker->uuid();
        $error = ['error' => ['code' => 101, 'message' => 'No user profile.']];

        app(Repository::class)->put('stale_'.$key, ['data' => $this->faker->word()], 604800);

        Log::shouldReceive('warning')->never();

        $result = $this->subject()->rememberWithFallback($key, 60, function () use ($error) {
            return $error;
        }, [], function ($value) {
            return !array_key_exists('error', (array) $value) || $value['error']['code'] === 101;
        });

        $this->assertEquals($error, $result);
        $this->assertEquals($error, app(Repository::class)->get($key)['value']);
        $this->assertEquals($error, app(Repository::class)->get('stale_'.$key));
    }

    #[Test]
    public function primary_cache_hit_with_accepted_error_does_not_invoke_callback(): void
    {
        $key = 'test-key-'.$this->faker->uuid();
        $error = ['error' => ['code' => 101, 'message' => 'No user profile.']];

        app(Repository::class)->put($key, $error, 60);

        $invoked = false;

        $result = $this->subject()->rememberWithFallback($key, 60, function () use (&$invoked) {
            $invoked = true;

            return [];
        }, [], function ($value) {
            return !array_key_exists('error', (array) $value) || $value['error']['code'] === 101;
        });

        $this->assertEquals($error, $result);
        $this->assertFalse($invoked);
    }

    #[Test]
    public function stale_fallback_repopulates_primary_cache_with_half_ttl(): void
    {
        $key = 'test-key-'.$this->faker->uuid();
        $stale_value = ['data' => $this->faker->word()];

        app(Repository::class)->put('stale_'.$key, $stale_value, 604800);

        Log::shouldReceive('warning')->once();

        $result = $this->subject()->rememberWithFallback($key, 60, function () {
            throw new RuntimeException('API is down');
        });

        $this->assertEquals($stale_value, $result);
        $this->assertEquals($stale_value, app(Repository::class)->get($key)['value']);

        $invoked = false;
        $this->travel(29)->seconds();
        $this->assertEquals($stale_value, $this->subject()->rememberWithFallback($key, 60, function () use (&$invoked) {
            $invoked = true;

            return ['data' => 'fresh'];
        }));
        app(DeferredCallbackCollection::class)->invoke();
        $this->assertFalse($invoked);

        $this->travel(2)->seconds();
        $this->assertEquals($stale_value, $this->subject()->rememberWithFallback($key, 60, function () use (&$invoked) {
            $invoked = true;

            return ['data' => 'fresh'];
        }));
        app(DeferredCallbackCollection::class)->invoke();
        $this->assertTrue($invoked);

        $this->travelBack();
    }

    #[Test]
    public function stale_fallback_due_to_error_repopulates_primary_cache_with_half_ttl(): void
    {
        $key = 'test-key-'.$this->faker->uuid();
        $stale_value = ['data' => $this->faker->word()];

        app(Repository::class)->put('stale_'.$key, $stale_value, 604800);

        Log::shouldReceive('warning')->once();

        $result = $this->subject()->rememberWithFallback($key, 60, function () {
            return ['error' => ['status' => 429, 'message' => 'Too Many Requests']];
        });

        $this->assertEquals($stale_value, $result);
        $this->assertEquals($stale_value, app(Repository::class)->get($key)['value']);
    }

    #[Test]
    public function stale_fallback_does_not_populate_primary_cache_when_ttl_is_zero(): void
    {
        $key = 'test-key-'.$this->faker->uuid();
        $stale_value = ['data' => $this->faker->word()];

        app(Repository::class)->put('stale_'.$key, $stale_value, 604800);

        Log::shouldReceive('warning')->once();

        $result = $this->subject()->rememberWithFallback($key, 0, function () {
            throw new RuntimeException('API is down');
        });

        $this->assertEquals($stale_value, $result);
        $this->assertNull(app(Repository::class)->get($key));
    }

    #[Test]
    public function cache_ttl_uses_area_override_when_configured(): void
    {
        config([
            'cache.ttl' => 600,
            'cache.ttls.profile' => 86400,
            'cache.ttls.menus' => 86400,
        ]);

        $this->assertSame(86400, $this->subject()->resolveTtl('profile'));
        $this->assertSame(86400, $this->subject()->resolveTtl('menus'));
    }

    #[Test]
    public function cache_ttl_falls_back_to_global_ttl_when_area_is_unset(): void
    {
        config([
            'cache.ttl' => 600,
            'cache.ttls.promos' => null,
            'cache.ttls.article' => null,
            'cache.ttls.articles' => null,
            'cache.ttls.calendar' => null,
        ]);

        $this->assertSame(600, $this->subject()->resolveTtl('promos'));
        $this->assertSame(600, $this->subject()->resolveTtl('article'));
        $this->assertSame(600, $this->subject()->resolveTtl('articles'));
        $this->assertSame(600, $this->subject()->resolveTtl('calendar'));
    }

    #[Test]
    public function cache_ttl_returns_zero_for_all_areas_when_global_ttl_is_zero(): void
    {
        config([
            'cache.ttl' => 0,
            'cache.ttls.profile' => 86400,
            'cache.ttls.menus' => 86400,
        ]);

        $this->assertSame(0, $this->subject()->resolveTtl('profile'));
        $this->assertSame(0, $this->subject()->resolveTtl('menus'));
        $this->assertSame(0, $this->subject()->resolveTtl('promos'));
    }

    #[Test]
    public function expired_primary_entry_serves_stale_immediately_and_refreshes_on_defer(): void
    {
        $key = 'test-key-'.$this->faker->uuid();
        $initial = ['data' => 'initial'];
        $updated = ['data' => 'updated'];
        $calls = 0;

        $subject = $this->subject();

        // Populate cache
        $first = $subject->rememberWithFallback($key, 60, function () use ($initial, &$calls) {
            $calls++;

            return $initial;
        });

        $this->assertEquals($initial, $first);
        $this->assertSame(1, $calls);

        // Travel past fresh TTL (within stale TTL)
        $this->travel(61)->seconds();

        // Next call serves the cached value immediately without invoking callback yet
        $second = $subject->rememberWithFallback($key, 60, function () use ($updated, &$calls) {
            $calls++;

            return $updated;
        });

        $this->assertEquals($initial, $second);
        $this->assertSame(1, $calls);

        // Running deferred callbacks executes the background refresh
        app(DeferredCallbackCollection::class)->invoke();

        $this->assertSame(2, $calls);
        $this->assertEquals($updated, app(Repository::class)->get('stale_'.$key));

        // Subsequent call gets the refreshed value without calling the API again
        $third = $subject->rememberWithFallback($key, 60, function () use (&$calls) {
            $calls++;

            return ['data' => 'should-not-run'];
        });

        $this->assertEquals($updated, $third);
        $this->assertSame(2, $calls);

        $this->travelBack();
    }

    #[Test]
    public function deferred_refresh_failure_preserves_good_data_and_backs_off(): void
    {
        $key = 'test-key-'.$this->faker->uuid();
        $initial = ['data' => 'good-copy'];
        $calls = 0;

        $subject = $this->subject();

        $subject->rememberWithFallback($key, 60, function () use ($initial, &$calls) {
            $calls++;

            return $initial;
        });

        $this->travel(61)->seconds();

        Log::shouldReceive('warning')->once();

        // Triggers SWR and queues a failing deferred refresh
        $result = $subject->rememberWithFallback($key, 60, function () use (&$calls) {
            $calls++;

            return ['error' => ['status' => 429, 'message' => 'Too Many Requests']];
        });

        $this->assertEquals($initial, $result);

        app(DeferredCallbackCollection::class)->invoke();
        $this->assertSame(2, $calls);

        // Stale copy was NOT overwritten by the error
        $this->assertEquals($initial, app(Repository::class)->get('stale_'.$key));

        // During half-TTL backoff (29s), another call is served as fresh and does not queue a refresh
        $this->travel(29)->seconds();

        $during_backoff = $subject->rememberWithFallback($key, 60, function () use (&$calls) {
            $calls++;

            return ['data' => 'should-not-run-during-backoff'];
        });

        app(DeferredCallbackCollection::class)->invoke();

        $this->assertEquals($initial, $during_backoff);
        $this->assertSame(2, $calls);

        $this->travelBack();
    }

    #[Test]
    public function deleted_primary_key_refreshes_synchronously_while_keeping_stale_fallback(): void
    {
        $key = 'test-key-'.$this->faker->uuid();
        $initial = ['data' => 'before-cms-save'];
        $updated = ['data' => 'after-cms-save'];

        $subject = $this->subject();

        $subject->rememberWithFallback($key, 60, fn () => $initial);

        // Simulate CMS clearing only the primary key while leaving stale_ intact
        app(Repository::class)->forget($key);

        // Next request fetches synchronously so the editor immediately sees fresh content
        $result = $subject->rememberWithFallback($key, 60, fn () => $updated);

        $this->assertEquals($updated, $result);
        $this->assertEquals($updated, app(Repository::class)->get('stale_'.$key));
    }

    #[Test]
    public function deferred_refresh_skips_callback_when_another_worker_already_refreshed(): void
    {
        $key = 'test-key-'.$this->faker->uuid();
        $initial = ['data' => 'initial'];
        $refreshed_by_other = ['data' => 'refreshed-by-other-worker'];

        $subject = $this->subject();
        $subject->rememberWithFallback($key, 60, fn () => $initial);

        $this->travel(61)->seconds();

        $invoked = false;
        $result = $subject->rememberWithFallback($key, 60, function () use (&$invoked) {
            $invoked = true;

            return ['data' => 'should-not-run'];
        });

        $this->assertEquals($initial, $result);

        // Simulate another worker refreshing the key before our deferred callback executes
        app(Repository::class)->put($key, [
            '__swr' => true,
            'value' => $refreshed_by_other,
            'fresh_until' => Carbon::now()->getTimestamp() + 60,
        ], 604800);

        app(DeferredCallbackCollection::class)->invoke();

        $this->assertFalse($invoked);
        $this->assertEquals($refreshed_by_other, app(Repository::class)->get($key)['value']);

        $this->travelBack();
    }

    #[Test]
    public function deferred_refresh_runs_directly_when_cache_store_does_not_support_locks(): void
    {
        $store = new class () implements Store {
            /** @var array<string, mixed> */
            private array $items = [];

            public function get($key)
            {
                return $this->items[$key] ?? null;
            }

            public function many(array $keys)
            {
                return [];
            }

            public function put($key, $value, $seconds)
            {
                $this->items[$key] = $value;

                return true;
            }

            public function putMany(array $values, $seconds)
            {
                return true;
            }

            public function increment($key, $value = 1)
            {
                return false;
            }

            public function decrement($key, $value = 1)
            {
                return false;
            }

            public function forever($key, $value)
            {
                $this->items[$key] = $value;

                return true;
            }

            public function forget($key)
            {
                unset($this->items[$key]);

                return true;
            }

            public function flush()
            {
                $this->items = [];

                return true;
            }

            public function getPrefix()
            {
                return '';
            }

            public function touch($key, $seconds)
            {
                return true;
            }
        };

        $cache = new Repository($store);
        $subject = $this->subject($cache);

        $key = 'test-key-'.$this->faker->uuid();
        $initial = ['data' => 'initial'];
        $updated = ['data' => 'updated'];

        $subject->rememberWithFallback($key, 60, fn () => $initial);

        $this->travel(61)->seconds();

        $result = $subject->rememberWithFallback($key, 60, fn () => $updated);
        $this->assertEquals($initial, $result);

        app(DeferredCallbackCollection::class)->invoke();

        $this->assertEquals($updated, $cache->get($key)['value']);
        $this->assertEquals($updated, $cache->get('stale_'.$key));

        $this->travelBack();
    }
}
