<?php

namespace App\Jobs;

use App\Services\ContentSyncService;
use App\Services\SitemapGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SyncContentJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public const SUPPORTED_EVENTS = [
        'site.updated',
        'page.updated',
        'page.deleted',
        'menu.updated',
        'promo.updated',
        'promo.deleted',
        'profile.updated',
        'profile.deleted',
        'news.updated',
        'news.deleted',
        'event.updated',
    ];

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $event,
        public array $payload = [],
    ) {
    }

    public function handle(ContentSyncService $sync, SitemapGenerator $sitemap): void
    {
        $siteId = isset($this->payload['site_id'])
            ? (int) $this->payload['site_id']
            : (int) config('content.site_id', 0);

        $rebuildSitemap = false;

        match ($this->event) {
            'site.updated' => $siteId > 0 ? $sync->syncSite($siteId) : null,
            'page.updated' => (function () use ($sync, &$rebuildSitemap) {
                if (! empty($this->payload['id'])) {
                    $sync->syncPage((int) $this->payload['id']);
                    $rebuildSitemap = true;
                }
            })(),
            'page.deleted' => (function () use ($sync, &$rebuildSitemap) {
                if (! empty($this->payload['id'])) {
                    $sync->deletePage((int) $this->payload['id']);
                    $rebuildSitemap = true;
                }
            })(),
            'menu.updated' => $siteId > 0 ? $sync->syncMenus($siteId) : null,
            'promo.updated' => (function () use ($sync, &$rebuildSitemap) {
                $sync->syncPromo(
                    isset($this->payload['id']) ? (int) $this->payload['id'] : null,
                    isset($this->payload['promo_group_id']) ? (int) $this->payload['promo_group_id'] : null,
                );
                $rebuildSitemap = true;
            })(),
            'promo.deleted' => (function () use ($sync, &$rebuildSitemap) {
                if (! empty($this->payload['id'])) {
                    $sync->deletePromo((int) $this->payload['id']);
                    $rebuildSitemap = true;
                }
            })(),
            'profile.updated' => (function () use ($sync, $siteId, &$rebuildSitemap) {
                if ($siteId > 0 && ! empty($this->payload['accessid'])) {
                    $sync->syncProfile($siteId, (string) $this->payload['accessid']);
                    $rebuildSitemap = true;
                } elseif ($siteId > 0) {
                    $sync->syncProfiles([$siteId]);
                    $rebuildSitemap = true;
                }
            })(),
            'profile.deleted' => (function () use ($sync, $siteId, &$rebuildSitemap) {
                if ($siteId > 0 && ! empty($this->payload['accessid'])) {
                    $sync->deleteProfile($siteId, (string) $this->payload['accessid']);
                    $rebuildSitemap = true;
                }
            })(),
            'news.updated' => (function () use ($sync, &$rebuildSitemap) {
                if (! empty($this->payload['id']) && ! empty($this->payload['application_id'])) {
                    $sync->syncArticle((int) $this->payload['id'], (int) $this->payload['application_id']);
                    $rebuildSitemap = true;
                }
            })(),
            'news.deleted' => (function () use ($sync, &$rebuildSitemap) {
                if (! empty($this->payload['id'])) {
                    $sync->deleteArticle((int) $this->payload['id']);
                    $rebuildSitemap = true;
                }
            })(),
            'event.updated' => $siteId > 0 ? $sync->syncEvents($siteId) : null,
            default => null,
        };

        if ($rebuildSitemap) {
            $sitemap->write();
        }
    }
}
