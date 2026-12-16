<?php

namespace Tests\Unit\Jobs;

use App\Jobs\SyncContentJob;
use App\Services\ContentSyncService;
use App\Services\SitemapGenerator;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class SyncContentJobTest extends TestCase
{
    #[Test]
    public function it_dispatches_every_supported_webhook_event_to_sync_service(): void
    {
        $sync = Mockery::mock(ContentSyncService::class);
        $sitemap = Mockery::mock(SitemapGenerator::class);

        $sync->shouldReceive('syncSite')->once()->with(1696);
        $sync->shouldReceive('syncPage')->once()->with(54057);
        $sync->shouldReceive('deletePage')->once()->with(54058);
        $sync->shouldReceive('syncMenus')->once()->with(1696);
        $sync->shouldReceive('syncPromo')->once()->with(101, 3001);
        $sync->shouldReceive('deletePromo')->once()->with(102);
        $sync->shouldReceive('syncProfile')->once()->with(1696, 'ab1234');
        $sync->shouldReceive('syncProfiles')->once()->with([1696]);
        $sync->shouldReceive('deleteProfile')->once()->with(1696, 'ab1234');
        $sync->shouldReceive('syncArticle')->once()->with(9001, 128);
        $sync->shouldReceive('deleteArticle')->once()->with(9002);
        $sync->shouldReceive('syncEvents')->once()->with(1696);

        // Sitemap rebuilt on page/promo/profile/news mutations (9 events)
        $sitemap->shouldReceive('write')->times(9);

        $cases = [
            ['site.updated', ['site_id' => 1696]],
            ['page.updated', ['id' => 54057, 'site_id' => 1696]],
            ['page.deleted', ['id' => 54058, 'site_id' => 1696]],
            ['menu.updated', ['site_id' => 1696]],
            ['promo.updated', ['id' => 101, 'promo_group_id' => 3001]],
            ['promo.deleted', ['id' => 102]],
            ['profile.updated', ['site_id' => 1696, 'accessid' => 'ab1234']],
            ['profile.updated', ['site_id' => 1696]],
            ['profile.deleted', ['site_id' => 1696, 'accessid' => 'ab1234']],
            ['news.updated', ['id' => 9001, 'application_id' => 128]],
            ['news.deleted', ['id' => 9002]],
            ['event.updated', ['site_id' => 1696]],
            ['unknown.event', []],
        ];

        foreach ($cases as [$event, $payload]) {
            (new SyncContentJob($event, $payload))->handle($sync, $sitemap);
        }

        $this->addToAssertionCount(1);
    }
}
