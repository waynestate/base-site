<?php

namespace Tests\Feature;

use App\Services\ContentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Waynestate\Api\Connector;
use Waynestate\Api\News;

final class LocalContentModeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'content.source' => 'local',
            'content.debug_headers' => true,
        ]);

        // Unplug both APIs: any runtime HTTP call fails the test immediately
        $this->app->bind(Connector::class, function () {
            return new class ('unplugged') extends Connector {
                public function sendRequest($method = null, $args = null, $postmethod = 'get', $tryagain = true, $buildquery = true)
                {
                    throw new \RuntimeException("Unexpected runtime WSU API call: {$method}");
                }
            };
        });

        $this->app->bind(News::class, function () {
            return new class () extends News {
                public function request($method = '', $params = [])
                {
                    throw new \RuntimeException("Unexpected runtime News API call: {$method}");
                }
            };
        });

        $this->seedLocalStore();
    }

    private function seedLocalStore(): void
    {
        $store = app(ContentStore::class);

        $site = [
            'id' => 1696,
            'title' => 'Institute of Gerontology',
            'short-title' => 'IOG',
            'subsite-folder' => null,
            'site_url' => 'https://iog.wayne.localhost/',
            'parent' => ['id' => null],
            'news' => ['application_id' => 128, 'route_path' => '/news/{$permalink}-{$id}'],
            'events' => ['path' => 'iog/'],
        ];

        $store->upsertPage(54057, 1696, '/', 'HomepageController', 'Welcome', true, true, [
            'site' => $site,
            'page' => [
                'id' => 54057,
                'controller' => 'HomepageController',
                'title' => 'Welcome',
                'description' => 'IOG home',
                'relative_url' => 'index',
                'content' => ['main' => '<p>Hello IOG</p>'],
                'keywords' => '',
                'updated-at' => '2026-11-20@16:00:19 EST',
            ],
            'menu' => ['id' => 1770],
            'data' => [],
        ]);

        $store->upsertPage(54051, 1696, 'about', 'ChildpageController', 'About IOG', true, true, [
            'site' => $site,
            'page' => [
                'id' => 54051,
                'controller' => 'ChildpageController',
                'title' => 'About IOG',
                'description' => 'About page',
                'relative_url' => 'about',
                'content' => ['main' => '<p>About body</p>'],
                'keywords' => '',
                'updated-at' => '2026-11-20@16:00:19 EST',
            ],
            'menu' => ['id' => 1770],
            'data' => [],
        ]);

        $store->upsertPage(54080, 1696, 'view', 'PromoController', 'View', true, false, [
            'site' => $site,
            'page' => [
                'id' => 54080,
                'controller' => 'PromoController',
                'title' => 'View',
                'description' => '',
                'relative_url' => 'view',
                'content' => ['main' => ''],
                'keywords' => '',
                'updated-at' => '',
            ],
            'menu' => ['id' => 1770],
            'data' => [],
        ]);

        $store->upsertPage(54081, 1696, 'news', 'ArticleController', 'News', true, true, [
            'site' => $site,
            'page' => [
                'id' => 54081,
                'controller' => 'ArticleController',
                'title' => 'News',
                'description' => '',
                'relative_url' => 'news',
                'content' => ['main' => ''],
                'keywords' => '',
                'updated-at' => '',
            ],
            'menu' => ['id' => 1770],
            'data' => [],
        ]);

        $store->upsertPage(54082, 1696, 'profile', 'ProfileController', 'Profile', true, false, [
            'site' => $site,
            'page' => [
                'id' => 54082,
                'controller' => 'ProfileController',
                'title' => 'Profile',
                'description' => '',
                'relative_url' => 'profile',
                'content' => ['main' => ''],
                'keywords' => '',
                'updated-at' => '',
            ],
            'menu' => ['id' => 1770],
            'data' => [],
        ]);

        $store->upsertMenus(1696, [
            1770 => [
                1 => [
                    'menu_item_id' => 1,
                    'page_id' => 54051,
                    'is_active' => '1',
                    'display_name' => 'About IOG',
                    'relative_url' => '/about',
                    'target' => '',
                    'class_name' => '',
                    'submenu' => [],
                ],
            ],
        ]);

        $store->upsertPromotions([
            [
                'promo_item_id' => 101,
                'promo_group_id' => 3001,
                'wcs_act_id' => 1696,
                'page_id' => '',
                'is_active' => 1,
                'start_date' => '0000-00-00 00:00:00',
                'end_date' => date('Y-m-d H:i:s', strtotime('+30 days')),
                'display_order' => 1,
                'title' => 'Active Promo Item',
                'description' => '<p>Promo details</p>',
                'excerpt' => 'Short excerpt',
                'link' => '',
                'relative_url' => '',
                'filename_url' => '',
                'filename_alt_text' => '',
                'option' => '',
            ],
            [
                'promo_item_id' => 102,
                'promo_group_id' => 3001,
                'wcs_act_id' => 1696,
                'is_active' => 1,
                'start_date' => '0000-00-00 00:00:00',
                'end_date' => date('Y-m-d H:i:s', strtotime('-5 days')),
                'display_order' => 2,
                'title' => 'Expired Promo Item',
            ],
        ]);

        $store->upsertTopics(128, [
            ['topic_id' => 5, 'slug' => 'research', 'name' => 'Research'],
        ]);

        $store->upsertArticle(128, [
            'id' => 9001,
            'application_id' => 128,
            'permalink' => 'iog-study',
            'title' => 'IOG Study Headline',
            'sub_title' => '',
            'short_title' => 'IOG Study',
            'meta_description' => 'Study summary',
            'body' => '<p>Full study body</p>',
            'article_date' => '2026-11-01 10:00:00',
            'expired_date' => null,
            'link' => url('/news/iog-study-9001'),
            'topics' => [['topic_id' => 5, 'slug' => 'research', 'name' => 'Research']],
            'faculty' => [['accessid' => 'ab1234', 'first_name' => 'Jane', 'last_name' => 'Smith']],
            'files' => [],
            'assets' => [],
            'featured' => null,
            'hero_image' => null,
            'social_image' => null,
        ]);

        $store->upsertProfile(1696, 'ab1234', 'Smith', [10 => 'Faculty'], [
            'groups' => [10 => 'Faculty'],
            'data' => [
                'AccessID' => 'ab1234',
                'First Name' => 'Jane',
                'Last Name' => 'Smith',
                'Title' => 'Professor',
            ],
            'courses' => [],
        ]);
    }

    #[Test]
    public function pages_promos_news_and_profiles_render_with_zero_api_calls(): void
    {
        foreach (['/', '/about', '/view/active-promo-101', '/news', '/news/iog-study-9001', '/profile/ab1234'] as $url) {
            $response = $this->get($url);
            $response->assertStatus(200);
            $response->assertHeader('X-Base-Content-Source', 'local');
            $response->assertHeader('X-Base-Api-Calls', '0');
            $this->assertNotNull($response->headers->get('X-Base-Render-Ms'));
        }
    }

    #[Test]
    public function missing_and_expired_routes_return_fast_404_with_zero_api_calls(): void
    {
        $this->withExceptionHandling();

        foreach (['/does-not-exist', '/view/expired-promo-102', '/view/missing-99999', '/profile/zz9999', '/news/missing-99999'] as $url) {
            $response = $this->get($url);
            $response->assertStatus(404);
            $response->assertHeader('X-Base-Content-Source', 'local');
            $response->assertHeader('X-Base-Api-Calls', '0');
        }
    }

    #[Test]
    public function repositories_and_helpers_operate_locally_with_zero_api_calls(): void
    {
        $store = app(ContentStore::class);
        $store->upsertEvents(1696, 'fulllisting', [
            ['event_id' => 1, 'end_date' => date('Y-m-d', strtotime('+2 days')), 'images' => []],
        ]);
        $store->upsertProfileGroups(1696, [
            'results' => [10 => ['id' => 10, 'parent_id' => 0, 'display_name' => 'Faculty', 'display_order' => 1]],
        ]);

        // EventRepository::getEventsFullListing
        $events = app(\App\Repositories\EventRepository::class)->getEventsFullListing(1696, 4);
        $this->assertCount(1, $events['events']);

        // HomepageRepository::getHomepagePromos
        $homepagePromos = app(\App\Repositories\HomepageRepository::class)->getHomepagePromos([]);
        $this->assertIsArray($homepagePromos);

        // MenuRepository::getAllMenus with missing page_menu_id initializes empty array
        $menus = app(\App\Repositories\MenuRepository::class)->getAllMenus(1696, null, 9999);
        $this->assertSame([], $menus[9999]);

        // ProfileRepository local listing, groups, and missing single profile
        $profileRepo = app(\App\Repositories\ProfileRepository::class);
        $this->assertCount(1, $profileRepo->getProfiles(1696, '10')['profiles']);
        $this->assertArrayHasKey(10, $profileRepo->getDropdownOfGroups(1696)['dropdown_groups']);
        $this->assertSame(['profile' => []], $profileRepo->getProfile(1696, 'zz9999'));

        // TopicRepository::find (found + missing)
        $topicRepo = app(\App\Repositories\TopicRepository::class);
        $this->assertSame('Research', $topicRepo->find('research')['topic']['data']['name']);
        $this->assertSame([], $topicRepo->find('does-not-exist')['topic']);

        // using_local_content returns false for /styleguide URIs
        $prevUri = $_SERVER['REQUEST_URI'] ?? null;
        $_SERVER['REQUEST_URI'] = '/styleguide/buttons';
        try {
            $this->assertFalse(using_local_content());
        } finally {
            if ($prevUri === null) {
                unset($_SERVER['REQUEST_URI']);
            } else {
                $_SERVER['REQUEST_URI'] = $prevUri;
            }
        }
    }
}
