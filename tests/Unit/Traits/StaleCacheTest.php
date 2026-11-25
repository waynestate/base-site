<?php

namespace Tests\Unit\Traits;

use App\Traits\StaleCache;
use Illuminate\Cache\Repository;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

final class StaleCacheTest extends TestCase
{
    private function subject(): object
    {
        return new class (app(Repository::class)) {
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
        $this->assertEquals($value, app(Repository::class)->get($key));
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
        $this->assertEquals($error, app(Repository::class)->get($key));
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
        $this->assertEquals($stale_value, app(Repository::class)->get($key));

        $this->travel(29)->seconds();
        $this->assertEquals($stale_value, app(Repository::class)->get($key));

        $this->travel(2)->seconds();
        $this->assertNull(app(Repository::class)->get($key));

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
        $this->assertEquals($stale_value, app(Repository::class)->get($key));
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
            'cache.ttls.articles' => null,
            'cache.ttls.calendar' => null,
        ]);

        $this->assertSame(600, $this->subject()->resolveTtl('promos'));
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
}
