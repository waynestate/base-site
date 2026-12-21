<?php

namespace Tests\Unit\Services;

use App\Services\ContentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ContentStoreTest extends TestCase
{
    use RefreshDatabase;

    private ContentStore $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->store = app(ContentStore::class);
    }

    #[Test]
    public function it_upserts_finds_and_prunes_pages_by_path(): void
    {
        $payload = [
            'site' => ['id' => 1696, 'title' => 'IOG', 'subsite-folder' => null, 'parent' => ['id' => null]],
            'page' => ['id' => 54057, 'controller' => 'HomepageController', 'title' => 'Welcome', 'content' => ['main' => '<p>Hi</p>']],
            'menu' => ['id' => 1770],
            'data' => [],
        ];

        $this->store->upsertPage(54057, 1696, '/', 'HomepageController', 'Welcome', true, true, $payload, '2026-11-20 16:00:19');
        $this->store->upsertPage(54059, 1696, 'about/people', 'ChildpageController', 'People', true, true, $payload, '2025-09-24 12:58:41');
        $this->store->upsertPage(54060, 1696, 'inactive', 'ChildpageController', 'Inactive', false, false, $payload, null);

        $this->assertSame('Welcome', $this->store->findPageByPath('/')['page']['title']);
        $this->assertSame('Welcome', $this->store->findPageByPath('/about/people')['page']['title']);
        $this->assertNull($this->store->findPageByPath('inactive'));
        $this->assertNull($this->store->findPageByPath('does-not-exist'));

        $this->store->prunePagesNotIn([54057]);
        $this->assertNotNull($this->store->findPageByPath('/'));
        $this->assertNull($this->store->findPageByPath('about/people'));
    }

    #[Test]
    public function it_stores_and_filters_active_non_expired_promotions(): void
    {
        $future = date('Y-m-d H:i:s', strtotime('+10 days'));
        $past = date('Y-m-d H:i:s', strtotime('-10 days'));

        $this->store->upsertPromotions([
            [
                'promo_item_id' => 101,
                'promo_group_id' => 3001,
                'wcs_act_id' => 1696,
                'is_active' => 1,
                'start_date' => '0000-00-00 00:00:00',
                'end_date' => $future,
                'display_order' => 1,
                'title' => 'Active Hero',
            ],
            [
                'promo_item_id' => 102,
                'promo_group_id' => 3001,
                'wcs_act_id' => 1696,
                'is_active' => 1,
                'start_date' => '0000-00-00 00:00:00',
                'end_date' => $past,
                'display_order' => 2,
                'title' => 'Expired Hero',
            ],
            [
                'promo_item_id' => 103,
                'promo_group_id' => 3001,
                'wcs_act_id' => 1696,
                'is_active' => 0,
                'start_date' => '0000-00-00 00:00:00',
                'end_date' => '0000-00-00 00:00:00',
                'display_order' => 3,
                'title' => 'Inactive Hero',
            ],
        ]);

        $listing = $this->store->getPromotionsByGroupIds([3001]);
        $this->assertArrayHasKey(101, $listing);
        $this->assertArrayNotHasKey(102, $listing);
        $this->assertArrayNotHasKey(103, $listing);

        $this->assertSame('Active Hero', $this->store->findActivePromotion(101)['title']);
        $this->assertNull($this->store->findActivePromotion(102));
        $this->assertNull($this->store->findActivePromotion(103));
        $this->assertNull($this->store->findActivePromotion(999999));
    }

    #[Test]
    public function it_stores_and_queries_profiles_articles_topics_events_and_sitemap(): void
    {
        $this->store->upsertMenus(1696, [1770 => [['menu_item_id' => 1]]]);
        $this->assertArrayHasKey(1770, $this->store->getMenus(1696));

        $this->store->upsertProfileGroups(1696, ['results' => [10 => ['id' => 10, 'parent_id' => 0, 'display_name' => 'Faculty', 'display_order' => 1]]]);
        $this->assertArrayHasKey(10, $this->store->getProfileGroups(1696)['results']);

        $this->store->upsertProfile(1696, 'ab1234', 'Smith', [10 => 'Faculty'], [
            'groups' => [10 => 'Faculty'],
            'data' => ['AccessID' => 'ab1234', 'First Name' => 'Jane', 'Last Name' => 'Smith'],
            'courses' => [],
        ]);
        $this->assertCount(1, $this->store->getProfiles(1696, ['10']));
        $this->assertCount(0, $this->store->getProfiles(1696, ['99']));
        $this->assertSame('Jane', $this->store->findProfile(1696, 'AB1234')['data']['First Name']);

        $this->store->upsertTopics(128, [
            ['topic_id' => 5, 'slug' => 'research', 'name' => 'Research'],
        ]);
        $this->assertSame('Research', $this->store->findTopicBySlug('research')['name']);

        $this->store->upsertArticle(128, [
            'id' => 9001,
            'permalink' => 'iog-study',
            'title' => 'IOG Study',
            'article_date' => '2026-11-01 10:00:00',
            'expired_date' => null,
            'topics' => [['topic_id' => 5, 'slug' => 'research', 'name' => 'Research']],
            'faculty' => [['accessid' => 'ab1234']],
        ]);
        $this->store->upsertArticle(128, [
            'id' => 9002,
            'permalink' => 'expired-story',
            'title' => 'Expired Story',
            'article_date' => '2020-01-01 10:00:00',
            'expired_date' => '2021-01-01 00:00:00',
            'topics' => [],
            'faculty' => [],
        ]);

        $articles = $this->store->getArticles([128], 10, 1);
        $this->assertCount(1, $articles['data']);
        $this->assertSame(9001, $articles['data'][0]['id']);
        $this->assertCount(1, $this->store->getArticles([128], 10, 1, [5])['data']);
        $this->assertCount(0, $this->store->getArticles([128], 10, 1, [999])['data']);
        $this->assertCount(1, $this->store->getFacultyArticles('ab1234', 10));
        $this->assertNotNull($this->store->findArticle(9001, [128]));
        $this->assertNull($this->store->findArticle(9002, [128]));

        // Cross-promoted/shared article whose primary application_id is 19 but also attached to 128
        $this->store->upsertArticle(19, [
            'id' => 46723,
            'application_id' => 19,
            'permalink' => 'shared-research-story',
            'title' => 'Shared Research Story',
            'article_date' => '2026-11-15 10:00:00',
            'expired_date' => null,
            'applications' => [['id' => 19], ['id' => 128]],
            'topics' => [],
            'faculty' => [],
        ]);
        $this->assertCount(2, $this->store->getArticles([128], 10, 1)['data']);
        $this->assertNotNull($this->store->findArticle(46723, [128]));

        $this->store->upsertEvents(1696, 'listing', [['event_id' => 1, 'date' => date('Y-m-d', strtotime('+2 days'))]]);
        $this->assertCount(1, $this->store->getEvents(1696, 'listing'));

        $this->store->upsertPage(54057, 1696, '/', 'HomepageController', 'Welcome', true, true, [
            'site' => ['id' => 1696, 'news' => ['application_id' => 128, 'route_path' => '/news/{$permalink}-{$id}']],
            'page' => ['id' => 54057],
        ], '2026-11-20 16:00:19');

        $entries = $this->store->getSitemapEntries('https://iog.wayne.localhost', '/news/{$permalink}-{$id}');
        $urls = array_column($entries, 'loc');
        $this->assertContains('https://iog.wayne.localhost/', $urls);
        $this->assertContains('https://iog.wayne.localhost/profile/ab1234', $urls);
        $this->assertContains('https://iog.wayne.localhost/news/iog-study-9001', $urls);
        $this->assertNotContains('https://iog.wayne.localhost/news/expired-story-9002', $urls);
    }

    #[Test]
    public function it_handles_empty_missing_invalid_and_deletion_edge_cases(): void
    {
        // Pages: prune empty, allActivePages, unparseable datetime
        $this->assertSame(0, $this->store->prunePagesNotIn([]));
        $this->store->upsertPage(1, 1696, '/', 'HomepageController', 'Home', true, true, ['page' => ['id' => 1]], 'not-a-valid-date-@@@');
        $this->assertCount(1, $this->store->allActivePages());

        // Menus missing
        $this->assertSame([], $this->store->getMenus(9999));

        // Promos: skip invalid item, empty groupIds, deletePromotion, sitemap promo inclusion/exclusion
        $this->assertSame(2, $this->store->upsertPromotions([
            ['title' => 'Missing ID'],
            [
                'promo_item_id' => 501,
                'promo_group_id' => 3001,
                'wcs_act_id' => 1696,
                'is_active' => 1,
                'start_date' => '0000-00-00 00:00:00',
                'end_date' => date('Y-m-d H:i:s', strtotime('+5 days')),
                'display_order' => 1,
                'title' => 'Active Sitemap Promo',
            ],
            [
                'promo_item_id' => 502,
                'promo_group_id' => 3001,
                'wcs_act_id' => 1696,
                'is_active' => 1,
                'start_date' => '0000-00-00 00:00:00',
                'end_date' => '0000-00-00 00:00:00',
                'display_end_date' => date('Y-m-d H:i:s', strtotime('-1 day')),
                'display_order' => 2,
                'title' => 'Display Expired Promo',
            ],
        ]));
        $this->assertSame([], $this->store->getPromotionsByGroupIds([]));

        $sitemapEntries = $this->store->getSitemapEntries('https://iog.wayne.localhost');
        $sitemapUrls = array_column($sitemapEntries, 'loc');
        $this->assertContains('https://iog.wayne.localhost/view/active-sitemap-promo-501', $sitemapUrls);
        $this->assertNotContains('https://iog.wayne.localhost/view/display-expired-promo-502', $sitemapUrls);

        $this->store->deletePromotion(501);
        $this->assertNull($this->store->findActivePromotion(501));

        // Profiles: missing groups, deleteProfile, missing profile
        $this->assertSame(['results' => []], $this->store->getProfileGroups(9999));
        $this->store->upsertProfile(1696, 'xy1234', 'Doe', [1 => 'Staff'], ['data' => ['AccessID' => 'xy1234'], 'groups' => [1 => 'Staff']]);
        $this->store->deleteProfile(1696, 'xy1234');
        $this->assertNull($this->store->findProfile(1696, 'xy1234'));

        // Topics: skip invalid topic, empty appIds, missing slug
        $this->store->upsertTopics(128, [['name' => 'No Slug']]);
        $this->assertSame([], $this->store->getTopics([]));
        $this->assertNull($this->store->findTopicBySlug('does-not-exist'));

        // Articles: skip invalid, empty appIds, wrong appId, delete, faculty empty + limit
        $this->store->upsertArticle(128, ['title' => 'Missing ID']);
        $this->assertSame([], $this->store->getArticles([]));
        $this->store->upsertArticle(128, [
            'id' => 7001,
            'application_id' => 128,
            'permalink' => 'story-one',
            'article_date' => '2026-11-02 10:00:00',
            'faculty' => [['accessid' => 'ab1234']],
            'topics' => [],
        ]);
        $this->store->upsertArticle(128, [
            'id' => 7002,
            'application_id' => 128,
            'permalink' => 'story-two',
            'article_date' => '2026-11-01 10:00:00',
            'faculty' => [['accessid' => 'ab1234']],
            'topics' => [],
        ]);
        $this->assertNull($this->store->findArticle(7001, [999]));
        $this->assertSame([], $this->store->getFacultyArticles(''));
        $this->assertCount(1, $this->store->getFacultyArticles('ab1234', 1));
        $this->store->deleteArticle(7001);
        $this->assertNull($this->store->findArticle(7001, [128]));

        // Events missing
        $this->assertSame([], $this->store->getEvents(9999, 'listing'));

        // Sync state
        $this->assertNull($this->store->getSyncState('unknown'));
        $this->store->recordSyncState('pages', ['synced' => 10]);
        $state = $this->store->getSyncState('pages');
        $this->assertSame('pages', $state['area']);
        $this->assertSame(['synced' => 10], $state['stats']);

        // Display-end-date expired promo returns null from findActivePromotion
        $this->assertNull($this->store->findActivePromotion(502));

        // getProfiles with null groupIds + skipping corrupt JSON rows
        \Illuminate\Support\Facades\DB::table('content_profiles')->insert([
            'site_id' => 1696,
            'accessid' => 'corrupt1',
            'last_name' => 'Bad',
            'groups' => '[]',
            'payload' => '{not-json',
            'synced_at' => now(),
        ]);
        $this->assertSame([], $this->store->getProfiles(1696, null));

        // Articles: corrupt JSON row, unmatched appId filter, payload primary application_id match, unmatched faculty
        \Illuminate\Support\Facades\DB::table('content_articles')->insert([
            'article_id' => 8888,
            'application_id' => 128,
            'permalink' => 'corrupt',
            'topics' => '[]',
            'faculty_accessids' => '[]',
            'payload' => '{not-json',
            'synced_at' => now(),
        ]);
        $this->assertNull($this->store->findArticle(8888, [128]));
        $this->assertCount(0, $this->store->getArticles([999], 10, 1)['data']);
        $this->assertCount(0, $this->store->getFacultyArticles('zz9999', 10));

        $this->store->upsertArticle(128, [
            'id' => 7003,
            'application_id' => 19,
            'permalink' => 'primary-app-19',
            'article_date' => '2026-11-03 10:00:00',
            'topics' => [],
            'faculty' => [],
        ]);
        $this->assertNotNull($this->store->findArticle(7003, [19]));
    }
}
