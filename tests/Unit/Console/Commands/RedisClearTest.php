<?php

namespace Tests\Unit\Console\Commands;

use Illuminate\Cache\Repository;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class RedisClearTest extends TestCase
{
    private function bindMockRedisCache(array $expected_keys_calls, array $expected_del_keys): void
    {
        config(['database.redis.options.prefix' => 'base:']);

        $redis = Mockery::mock();

        foreach ($expected_keys_calls as [$pattern, $returned_keys]) {
            $redis->shouldReceive('keys')->once()->with($pattern)->andReturn($returned_keys);
        }

        foreach ($expected_del_keys as $key) {
            $redis->shouldReceive('del')->once()->with($key)->andReturn(1);
        }

        $store = Mockery::mock();
        $store->shouldReceive('getRedis')->andReturn($redis);

        $cache = Mockery::mock(Repository::class);
        $cache->shouldReceive('getStore')->andReturn($store);

        $this->app->instance(Repository::class, $cache);
    }

    #[Test]
    public function redis_clear_deletes_primary_keys_and_preserves_stale_keys_by_default(): void
    {
        $this->bindMockRedisCache(
            [['*', [
                'base:cms.promotions.listingabc',
                'base:profile.users.viewdef',
                'base:stale_cms.promotions.listingabc',
                'base:stale_profile.users.viewdef',
            ]]],
            [
                'cms.promotions.listingabc',
                'profile.users.viewdef',
            ]
        );

        $this->artisan('redis:clear')
            ->expectsOutput('The number of keys deleted: 2')
            ->assertExitCode(0);
    }

    #[Test]
    public function redis_clear_with_area_deletes_only_that_areas_primary_keys(): void
    {
        $this->bindMockRedisCache(
            [['cms.promotions.*', [
                'base:cms.promotions.listingabc',
                'base:cms.promotions.infoxyz',
            ]]],
            [
                'cms.promotions.listingabc',
                'cms.promotions.infoxyz',
            ]
        );

        $this->artisan('redis:clear', ['area' => 'cms.promotions'])
            ->expectsOutput('The number of keys deleted: 2')
            ->assertExitCode(0);
    }

    #[Test]
    public function redis_clear_with_include_stale_deletes_stale_keys_too(): void
    {
        $this->bindMockRedisCache(
            [['*', [
                'base:cms.promotions.listingabc',
                'base:stale_cms.promotions.listingabc',
            ]]],
            [
                'cms.promotions.listingabc',
                'stale_cms.promotions.listingabc',
            ]
        );

        $this->artisan('redis:clear', ['--include-stale' => true])
            ->expectsOutput('The number of keys deleted: 2')
            ->assertExitCode(0);
    }

    #[Test]
    public function redis_clear_with_area_and_include_stale_deletes_only_that_areas_primary_and_stale_keys(): void
    {
        $this->bindMockRedisCache(
            [
                ['cms.promotions.*', ['base:cms.promotions.listingabc']],
                ['stale_cms.promotions.*', ['base:stale_cms.promotions.listingabc']],
            ],
            [
                'cms.promotions.listingabc',
                'stale_cms.promotions.listingabc',
            ]
        );

        $this->artisan('redis:clear', ['area' => 'cms.promotions', '--include-stale' => true])
            ->expectsOutput('The number of keys deleted: 2')
            ->assertExitCode(0);
    }
}
