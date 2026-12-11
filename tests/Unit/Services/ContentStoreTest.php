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
}
