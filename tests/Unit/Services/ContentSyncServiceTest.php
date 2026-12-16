<?php

namespace Tests\Unit\Services;

use App\Services\ContentStore;
use App\Services\ContentSyncService;
use App\Services\SitemapGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Waynestate\Api\Connector;
use Waynestate\Api\News;

final class ContentSyncServiceTest extends TestCase
{
    use RefreshDatabase;

    private string $sitemapPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sitemapPath = storage_path('framework/testing/sync-sitemap-'.uniqid().'.xml');
        config(['content.sitemap_path' => $this->sitemapPath]);
    }

    protected function tearDown(): void
    {
        @unlink($this->sitemapPath);
        parent::tearDown();
    }

    #[Test]
    public function it_performs_full_site_sync_and_discovers_dependencies(): void
    {
        config([
            'base.profile.site_id' => 2000,
            'base.global.all.promos' => ['hero' => ['id' => 3001]],
            'base.global.sites' => [1696 => ['promos' => ['footer' => ['id' => 3002]]]],
        ]);

        // Unset $_SERVER keys to cover CLI default initialization in constructor
        $prevHost = $_SERVER['HTTP_HOST'] ?? null;
        $prevUri = $_SERVER['REQUEST_URI'] ?? null;
        unset($_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI']);

        $wsuApi = $this->makeFakeConnector(function (string $method, array $params): array {
            return match ($method) {
                'cms.site.info' => [
                    'site' => [
                        'wcs_act_id' => 1696,
                        'main_url' => 'https://iog.wayne.localhost/',
                        'profile_site_id' => 1696,
                        'news_application_id' => 128,
                        'news_route_path' => '/news/{$permalink}-{$id}',
                    ],
                ],
                'cms.pages.routes' => [
                    'routes' => [54057 => ['page_id' => 54057, 'path' => '/']],
                ],
                'cms.pages.listing' => [
                    'pages' => [
                        0 => 'invalid-skip',
                        54057 => [
                            'site' => ['id' => 1696, 'news' => ['application_id' => 128]],
                            'page' => ['id' => 54057, 'controller' => 'HomepageController', 'title' => 'Welcome', 'relative_url' => 'index'],
                            'menu' => ['id' => 1770],
                            'data' => [
                                'profile_site_id' => '1697',
                                'non-string' => ['ignored'],
                                'modular-news-row' => '{"id": 129}',
                                'modular-events-row' => '{"id": 1698}',
                                'modular-catalog-1' => '{"id": 9001,}',
                                'modular-banner' => '9002',
                            ],
                            '_meta' => ['path' => '/', 'is_active' => true, 'include_in_sitemap' => true, 'updated_at' => '2026-12-01 10:00:00'],
                        ],
                    ],
                ],
                'cms.menuitems.listing' => [
                    1770 => [1 => ['menu_item_id' => 1, 'display_name' => 'Home']],
                ],
                'cms.promotiongroup.listing' => [
                    'groups' => [3001 => ['promo_group_id' => 3001]],
                ],
                'cms.promotions.listing' => [
                    'promotions' => [
                        101 => [
                            'promo_item_id' => 101,
                            'promo_group_id' => 3001,
                            'wcs_act_id' => 1696,
                            'is_active' => 1,
                            'title' => 'Hero',
                        ],
                    ],
                ],
                'profile.groups.listing' => [
                    'results' => [10 => ['id' => 10, 'display_name' => 'Faculty']],
                ],
                'profile.users.bulk' => [
                    'profiles' => [
                        ['data' => ['AccessID' => ''], 'groups' => []],
                        ['data' => ['AccessID' => 'ab1234', 'Last Name' => 'Smith'], 'groups' => [10 => 'Faculty'], 'courses' => []],
                    ],
                ],
                'calendar.events.listing' => [
                    'events' => [['event_id' => 1, 'date' => date('Y-m-d', strtotime('+1 day'))]],
                ],
                'calendar.events.fulllisting' => [
                    'events' => [['event_id' => 1, 'end_date' => date('Y-m-d', strtotime('+1 day'))]],
                ],
                default => [],
            };
        });

        $newsApi = $this->makeFakeNews(function (string $method, array $params): array {
            if ($method === 'topics') {
                return ['data' => [['topic_id' => 5, 'slug' => 'research', 'name' => 'Research']]];
            }

            if ($method === 'articles') {
                $page = (int) ($params['page'] ?? 1);
                if ($page === 1) {
                    return [
                        'data' => [['id' => 9001, 'application_id' => 128, 'permalink' => 'story-1']],
                        'meta' => ['current_page' => 1, 'last_page' => 2],
                    ];
                }

                return [
                    'data' => [['id' => 9002, 'application_id' => 128, 'permalink' => 'story-2']],
                    'meta' => ['current_page' => 2, 'last_page' => 2],
                ];
            }

            return [];
        });

        $this->app->instance(News::class, $newsApi);

        try {
            $store = app(ContentStore::class);
            $sync = new ContentSyncService($store, $wsuApi, app(SitemapGenerator::class));
            $result = $sync->syncSite(1696, '2026-11-01 00:00:00');

            $this->assertSame(1696, $result['site_id']);
            $this->assertSame(1, $result['stats']['pages']['synced']);
            $this->assertSame(1, $result['stats']['menus']['menus']);
            $this->assertSame(1, $result['stats']['promos']['items']);
            $this->assertGreaterThanOrEqual(1, $result['stats']['profiles']['profiles']);
            $this->assertGreaterThanOrEqual(2, $result['stats']['news']['articles']);
            $this->assertFileExists($this->sitemapPath);

            $this->assertContains(3001, $result['dependencies']['promo_group_ids']);
            $this->assertContains(3002, $result['dependencies']['promo_group_ids']);
            $this->assertContains(9001, $result['dependencies']['promo_group_ids']);
            $this->assertContains(9002, $result['dependencies']['promo_group_ids']);
            $this->assertContains(1697, $result['dependencies']['profile_site_ids']);
            $this->assertContains(2000, $result['dependencies']['profile_site_ids']);
            $this->assertContains(129, $result['dependencies']['news_application_ids']);
            $this->assertContains(1698, $result['dependencies']['event_site_ids']);
        } finally {
            if ($prevHost !== null) {
                $_SERVER['HTTP_HOST'] = $prevHost;
            }
            if ($prevUri !== null) {
                $_SERVER['REQUEST_URI'] = $prevUri;
            }
        }
    }

    #[Test]
    public function it_handles_single_item_syncs_deletes_errors_and_profile_listing_fallback(): void
    {
        $wsuApi = $this->makeFakeConnector(function (string $method, array $params): array {
            return match ($method) {
                'cms.pages.view' => match ((int) ($params['page_id'] ?? 0)) {
                    1 => [
                        'page' => ['site' => ['id' => 1696], 'page' => ['id' => 1, 'controller' => 'ChildpageController', 'title' => 'Active', 'relative_url' => 'active']],
                        'meta' => ['site_id' => 1696, 'path' => 'active', 'is_active' => true, 'include_in_sitemap' => true],
                    ],
                    2 => [
                        'page' => ['site' => ['id' => 1696], 'page' => ['id' => 2, 'controller' => 'ChildpageController', 'title' => 'Inactive', 'relative_url' => 'inactive']],
                        'meta' => ['site_id' => 1696, 'path' => 'inactive', 'is_active' => false],
                    ],
                    default => ['error' => ['code' => 101]],
                },
                'cms.menuitems.listing' => ['error' => ['code' => 500]],
                'cms.promotions.info' => (int) ($params['promo_item_id'] ?? 0) === 101
                    ? ['promotion' => ['promo_item_id' => 101, 'promo_group_id' => 3001, 'is_active' => 1, 'title' => 'One']]
                    : ['error' => ['code' => 101]],
                'cms.promotions.listing' => [
                    'promotions' => [102 => ['promo_item_id' => 102, 'promo_group_id' => 3001, 'is_active' => 1, 'title' => 'GroupItem']],
                ],
                'profile.groups.listing' => ['results' => []],
                'profile.users.bulk' => ['error' => ['code' => 6, 'message' => 'Unknown method']],
                'profile.users.listing' => [
                    0 => 'invalid-skip',
                    500 => ['data' => ['AccessID' => 'cd5678', 'Last Name' => 'Jones'], 'groups' => [10 => 'Faculty']],
                ],
                'profile.users.view' => ($params['accessid'] ?? '') === 'cd5678'
                    ? ['profiles' => [1696 => ['data' => ['AccessID' => 'cd5678', 'Last Name' => 'Jones'], 'groups' => [10 => 'Faculty']]], 'courses' => [['code' => 'BIO101']]]
                    : ['error' => ['code' => 101]],
                'calendar.events.listing', 'calendar.events.fulllisting' => ['error' => ['code' => 500]],
                default => [],
            };
        });

        $newsApi = $this->makeFakeNews(function (string $method, array $params): array {
            if ($method === 'articles') {
                return ['data' => []];
            }
            if ($method === 'articles/9001') {
                return ['data' => ['id' => 9001, 'application_id' => 128, 'permalink' => 'single']];
            }

            return [];
        });

        $this->app->instance(News::class, $newsApi);

        $store = app(ContentStore::class);
        $sync = new ContentSyncService($store, $wsuApi, app(SitemapGenerator::class));

        // Single page sync: active, inactive, not found, explicit delete
        $this->assertTrue($sync->syncPage(1));
        $this->assertNotNull($store->findPageByPath('active'));
        $this->assertFalse($sync->syncPage(2));
        $this->assertFalse($sync->syncPage(999));
        $sync->deletePage(1);
        $this->assertNull($store->findPageByPath('active'));

        // Menus error
        $this->assertSame(['menus' => 0], $sync->syncMenus(1696));

        // Promos: single active, single missing/delete, by group, neither, explicit delete, and empty groups listing
        $this->assertSame(['items' => 1, 'groups' => 1], $sync->syncPromotions(1696, [3001]));
        $this->assertSame(1, $sync->syncPromo(101, null));
        $this->assertSame(0, $sync->syncPromo(999, null));
        $this->assertSame(1, $sync->syncPromo(null, 3001));
        $this->assertSame(0, $sync->syncPromo(null, null));
        $sync->deletePromo(101);
        $this->assertNull($store->findActivePromotion(101));

        // Profiles: bulk fallback to listing+view, single sync found/missing, explicit delete
        $profileResult = $sync->syncProfiles([1696]);
        $this->assertSame(1, $profileResult['profiles']);
        $this->assertTrue($sync->syncProfile(1696, 'cd5678'));
        $this->assertFalse($sync->syncProfile(1696, 'zz9999'));
        $sync->deleteProfile(1696, 'cd5678');
        $this->assertNull($store->findProfile(1696, 'cd5678'));

        // News: empty break, single found/missing, explicit delete
        $this->assertSame(['articles' => 0, 'topics' => 0], $sync->syncNews([128]));
        $this->assertTrue($sync->syncArticle(9001, 128));
        $this->assertFalse($sync->syncArticle(9999, 128));
        $sync->deleteArticle(9001);
        $this->assertNull($store->findArticle(9001, [128]));

        // Events error fallback
        $this->assertSame(0, $sync->syncEvents(1696));
    }

    private function makeFakeConnector(callable $handler): Connector
    {
        return new class ($handler) extends Connector {
            /** @var callable */
            private $handler;

            public function __construct(callable $handler)
            {
                parent::__construct('fake-key');
                $this->handler = $handler;
            }

            public function sendRequest($method = null, $args = null, $postmethod = 'get', $tryagain = true, $buildquery = true)
            {
                return ($this->handler)((string) $method, (array) $args);
            }
        };
    }

    private function makeFakeNews(callable $handler): News
    {
        return new class ($handler) extends News {
            /** @var callable */
            private $handler;

            public function __construct(callable $handler)
            {
                parent::__construct(['key' => 'fake', 'cache' => '', 'endpoint' => '']);
                $this->handler = $handler;
            }

            public function request($method = '', $params = [])
            {
                return ($this->handler)((string) $method, (array) $params);
            }
        };
    }
}
