<?php

namespace Tests\Unit\Repositories;

use App\Repositories\ArticleRepository;
use App\Repositories\EventRepository;
use App\Repositories\HomepageRepository;
use App\Repositories\MenuRepository;
use App\Repositories\ModularPageRepository;
use App\Repositories\ProfileRepository;
use App\Repositories\PromoRepository;
use App\Repositories\TopicRepository;
use Illuminate\Cache\Repository;
use Illuminate\Support\Carbon;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Waynestate\Api\Connector;
use Waynestate\Api\News;

final class CachePrefixTest extends TestCase
{
    /** @var array<string, array{value: mixed, ttl: mixed}> */
    private array $captured = [];

    private function mockCapturingCache(): Repository
    {
        $this->captured = [];

        $cache = Mockery::mock(Repository::class);
        $cache->shouldReceive('get')->andReturn(null);
        $cache->shouldReceive('put')->andReturnUsing(function (string $key, $value, $ttl) {
            $this->captured[$key] = ['value' => $value, 'ttl' => $ttl];

            return true;
        });

        $this->app->instance(Repository::class, $cache);

        return $cache;
    }

    private function assertFreshTtl(int $expected_seconds, string $key): void
    {
        $entry = $this->captured[$key]['value'];
        $this->assertIsArray($entry);
        $this->assertTrue($entry['__swr'] ?? false);
        $this->assertSame(Carbon::now()->getTimestamp() + $expected_seconds, $entry['fresh_until']);
    }

    #[Test]
    public function profile_repository_caches_under_profile_and_articles_prefixes_with_area_ttls(): void
    {
        $this->freezeTime();

        config([
            'cache.ttl' => 600,
            'cache.ttls.profile' => 86400,
            'cache.ttls.articles' => null,
        ]);

        $cache = $this->mockCapturingCache();

        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('nextRequestProduction')->andReturn(true);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.listing', Mockery::type('array'))->andReturn([]);
        $wsuApi->shouldReceive('sendRequest')->with('profile.groups.listing', Mockery::type('array'))->andReturn(['results' => []]);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.view', Mockery::type('array'))->andReturn([
            'profiles' => [1 => ['data' => ['AccessID' => 'aa1234', 'First Name' => 'A', 'Last Name' => 'B']]],
            'courses' => [],
        ]);

        $newsApi = Mockery::mock(News::class);
        $newsApi->shouldReceive('request')->andReturn(['data' => []]);

        $repo = app(ProfileRepository::class, ['wsuApi' => $wsuApi, 'newsApi' => $newsApi, 'cache' => $cache]);
        $repo->getProfiles(1);
        $repo->getDropdownOfGroups(1);
        $repo->getProfile(1, 'aa1234');

        $primary_keys = array_filter(array_keys($this->captured), fn ($key) => !str_starts_with($key, 'stale_'));
        $profile_keys = array_filter($primary_keys, fn ($key) => str_starts_with($key, 'profile.'));
        $article_keys = array_filter($primary_keys, fn ($key) => str_starts_with($key, 'articles.'));

        $this->assertCount(3, $profile_keys);
        $this->assertCount(1, $article_keys);

        foreach ($profile_keys as $key) {
            $this->assertFreshTtl(86400, $key);
        }

        foreach ($article_keys as $key) {
            $this->assertFreshTtl(600, $key);
        }
    }

    #[Test]
    public function menu_repository_caches_under_cms_menuitems_prefix_with_menus_ttl(): void
    {
        $this->freezeTime();

        config([
            'cache.ttl' => 600,
            'cache.ttls.menus' => 86400,
        ]);

        $cache = $this->mockCapturingCache();

        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.menuitems.listing', Mockery::type('array'))->andReturn([]);

        app(MenuRepository::class, ['wsuApi' => $wsuApi, 'cache' => $cache])->getAllMenus(1);

        $primary_keys = array_values(array_filter(array_keys($this->captured), fn ($key) => !str_starts_with($key, 'stale_')));
        $this->assertCount(1, $primary_keys);
        $this->assertStringStartsWith('cms.menuitems.', $primary_keys[0]);
        $this->assertFreshTtl(86400, $primary_keys[0]);
    }

    #[Test]
    public function promo_repositories_cache_under_cms_promotions_prefix(): void
    {
        $this->freezeTime();

        config([
            'cache.ttl' => 600,
            'cache.ttls.promos' => null,
        ]);

        $cache = $this->mockCapturingCache();

        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.info', Mockery::type('array'))->andReturn(['promotion' => []]);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->andReturn(['promotions' => []]);

        app(PromoRepository::class, ['wsuApi' => $wsuApi, 'cache' => $cache])->getPromoView(1);
        app(HomepageRepository::class, ['wsuApi' => $wsuApi, 'cache' => $cache])->getHomepagePromos([]);
        app(ModularPageRepository::class, ['wsuApi' => $wsuApi, 'cache' => $cache])->getPromos([
            'components' => ['test' => []],
            'group_reference' => [1 => 'test'],
            'group_config' => [],
        ], 1);

        $primary_keys = array_values(array_filter(array_keys($this->captured), fn ($key) => !str_starts_with($key, 'stale_')));
        $this->assertCount(3, $primary_keys);

        foreach ($primary_keys as $key) {
            $this->assertStringStartsWith('cms.promotions.', $key);
            $this->assertFreshTtl(600, $key);
        }
    }

    #[Test]
    public function news_and_topic_repositories_cache_under_articles_prefix(): void
    {
        $this->freezeTime();

        config([
            'cache.ttl' => 600,
            'cache.ttls.article' => 604800,
            'cache.ttls.articles' => null,
        ]);

        $cache = $this->mockCapturingCache();

        $newsApi = Mockery::mock(News::class);
        $newsApi->shouldReceive('request')->andReturn(['data' => []]);

        app(ArticleRepository::class, ['newsApi' => $newsApi, 'cache' => $cache])->listing(1);
        $listing_keys = array_values(array_filter(array_keys($this->captured), fn ($key) => !str_starts_with($key, 'stale_')));
        $this->assertCount(1, $listing_keys);
        $this->assertStringStartsWith('articles.', $listing_keys[0]);
        $this->assertFreshTtl(600, $listing_keys[0]);

        app(ArticleRepository::class, ['newsApi' => $newsApi, 'cache' => $cache])->find(1, 1);
        app(TopicRepository::class, ['newsApi' => $newsApi, 'cache' => $cache])->listing(1);
        app(TopicRepository::class, ['newsApi' => $newsApi, 'cache' => $cache])->find('science');

        $primary_keys = array_values(array_filter(array_keys($this->captured), fn ($key) => !str_starts_with($key, 'stale_')));
        $long_ttl_keys = array_values(array_diff($primary_keys, $listing_keys));
        $this->assertCount(3, $long_ttl_keys);

        foreach ($long_ttl_keys as $key) {
            $this->assertStringStartsWith('articles.', $key);
            $this->assertFreshTtl(604800, $key);
        }
    }

    #[Test]
    public function event_repository_caches_under_calendar_prefix(): void
    {
        $this->freezeTime();

        config([
            'cache.ttl' => 600,
            'cache.ttls.calendar' => null,
        ]);

        $cache = $this->mockCapturingCache();

        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('nextRequestProduction')->andReturn(true);
        $wsuApi->shouldReceive('sendRequest')->andReturn(['events' => []]);

        app(EventRepository::class, ['wsuApi' => $wsuApi, 'cache' => $cache])->getEvents(1);
        app(EventRepository::class, ['wsuApi' => $wsuApi, 'cache' => $cache])->getEventsFullListing(1);

        $primary_keys = array_values(array_filter(array_keys($this->captured), fn ($key) => !str_starts_with($key, 'stale_')));
        $this->assertCount(2, $primary_keys);

        foreach ($primary_keys as $key) {
            $this->assertStringStartsWith('calendar.', $key);
            $this->assertFreshTtl(600, $key);
        }
    }
}
