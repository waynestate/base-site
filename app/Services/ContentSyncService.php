<?php

namespace App\Services;

use Illuminate\Support\Str;
use Waynestate\Api\Connector;
use Waynestate\Api\News;

class ContentSyncService
{
    protected ?News $newsApi = null;

    public function __construct(
        protected ContentStore $store,
        protected Connector $wsuApi,
        protected SitemapGenerator $sitemap,
    ) {
        // Waynestate\Api\Connector reads $_SERVER['HTTP_HOST'] and $_SERVER['REQUEST_URI'] for Referer
        if (empty($_SERVER['HTTP_HOST'])) {
            $_SERVER['HTTP_HOST'] = parse_url((string) config('app.url', 'http://localhost'), PHP_URL_HOST) ?: 'localhost';
        }
        if (empty($_SERVER['REQUEST_URI'])) {
            $_SERVER['REQUEST_URI'] = '/';
        }
    }

    protected function newsApi(): News
    {
        return $this->newsApi ??= app(News::class);
    }

    /**
     * Run a full or incremental sync for a CMS site and its discovered dependencies.
     *
     * @param  array<int, string>|null  $only
     * @return array<string, mixed>
     */
    public function syncSite(int $siteId, ?string $since = null, ?array $only = null, bool $writeSitemap = true): array
    {
        $startedAt = microtime(true);
        $areas = $only ?: ['pages', 'menus', 'promos', 'profiles', 'news', 'events'];
        $stats = [];

        $siteInfo = $this->wsuApi->sendRequest('cms.site.info', [
            'method' => 'cms.site.info',
            'site_id' => $siteId,
        ]);
        $siteRecord = is_array($siteInfo['site'] ?? null) ? $siteInfo['site'] : [];

        if (in_array('pages', $areas, true)) {
            $stats['pages'] = $this->syncPages($siteId, $since);
        }

        $dependencies = $this->discoverDependencies($siteId, $siteRecord);

        if (in_array('menus', $areas, true)) {
            $stats['menus'] = $this->syncMenus($siteId);
        }

        if (in_array('promos', $areas, true)) {
            $stats['promos'] = $this->syncPromotions($siteId, $dependencies['promo_group_ids'], $since);
        }

        if (in_array('profiles', $areas, true)) {
            $stats['profiles'] = $this->syncProfiles($dependencies['profile_site_ids']);
        }

        if (in_array('news', $areas, true)) {
            $stats['news'] = $this->syncNews($dependencies['news_application_ids'], $since);
        }

        if (in_array('events', $areas, true)) {
            $stats['events'] = $this->syncAllEvents($dependencies['event_site_ids']);
        }

        if ($writeSitemap) {
            $baseUrl = ! empty($siteRecord['main_url']) ? (string) $siteRecord['main_url'] : (string) config('app.url');
            $newsRoutePath = ! empty($siteRecord['news_route_path']) ? (string) $siteRecord['news_route_path'] : null;
            $stats['sitemap'] = $this->sitemap->write(null, $baseUrl, $newsRoutePath);
        }

        $elapsedMs = round((microtime(true) - $startedAt) * 1000, 1);
        $this->store->recordSyncState('full', ['site_id' => $siteId, 'elapsed_ms' => $elapsedMs]);

        return [
            'site_id' => $siteId,
            'since' => $since,
            'elapsed_ms' => $elapsedMs,
            'dependencies' => $dependencies,
            'stats' => $stats,
        ];
    }

    /**
     * Sync all pages for a site (and subsites), pruning removed routes.
     *
     * @return array{synced: int, pruned: int}
     */
    public function syncPages(int $siteId, ?string $since = null): array
    {
        // Reconcile route manifest first so deleted/deactivated pages are pruned
        $manifest = $this->wsuApi->sendRequest('cms.pages.routes', [
            'method' => 'cms.pages.routes',
            'site_id' => $siteId,
            'include_subsites' => true,
            'is_active' => 1,
        ]);

        $activePageIds = [];
        if (is_array($manifest['routes'] ?? null)) {
            $activePageIds = array_map('intval', array_keys($manifest['routes']));
        }

        $params = [
            'method' => 'cms.pages.listing',
            'site_id' => $siteId,
            'include_subsites' => true,
            'is_active' => 1,
            'format' => 'base',
        ];
        if ($since !== null && $since !== '') {
            $params['updated_since'] = $since;
        }

        $response = $this->wsuApi->sendRequest('cms.pages.listing', $params);
        $synced = 0;

        foreach ((array) ($response['pages'] ?? []) as $pageId => $payload) {
            if (! is_array($payload) || empty($payload['page']['id'])) {
                continue;
            }

            $meta = $payload['_meta'] ?? [];
            unset($payload['_meta']);

            $this->store->upsertPage(
                (int) $payload['page']['id'],
                (int) ($payload['site']['id'] ?? $siteId),
                (string) ($meta['path'] ?? $payload['page']['relative_url'] ?? '/'),
                (string) ($payload['page']['controller'] ?? 'ChildpageController'),
                (string) ($payload['page']['title'] ?? ''),
                (bool) ($meta['is_active'] ?? true),
                (bool) ($meta['include_in_sitemap'] ?? true),
                $payload,
                $meta['updated_at'] ?? null,
            );
            $synced++;
        }

        $pruned = ! empty($activePageIds) ? $this->store->prunePagesNotIn($activePageIds) : 0;
        $this->store->recordSyncState('pages', ['synced' => $synced, 'pruned' => $pruned]);

        return ['synced' => $synced, 'pruned' => $pruned];
    }

    /**
     * Pull and upsert a single page by ID (used by page.updated webhook).
     */
    public function syncPage(int $pageId): bool
    {
        $response = $this->wsuApi->sendRequest('cms.pages.view', [
            'method' => 'cms.pages.view',
            'page_id' => $pageId,
        ]);

        if (! is_array($response) || ! empty($response['error']) || empty($response['page']['page']['id'])) {
            $this->store->deletePage($pageId);

            return false;
        }

        $payload = $response['page'];
        $meta = $response['meta'] ?? [];

        if (isset($meta['is_active']) && ! $meta['is_active']) {
            $this->store->deletePage($pageId);

            return false;
        }

        $this->store->upsertPage(
            $pageId,
            (int) ($meta['site_id'] ?? $payload['site']['id'] ?? 0),
            (string) ($meta['path'] ?? $payload['page']['relative_url'] ?? '/'),
            (string) ($payload['page']['controller'] ?? 'ChildpageController'),
            (string) ($payload['page']['title'] ?? ''),
            true,
            (bool) ($meta['include_in_sitemap'] ?? true),
            $payload,
            $meta['updated_at'] ?? null,
        );

        return true;
    }

    public function deletePage(int $pageId): void
    {
        $this->store->deletePage($pageId);
    }

    /**
     * Sync all menus for a site (and its subsites).
     *
     * @return array{menus: int}
     */
    public function syncMenus(int $siteId): array
    {
        $menus = $this->wsuApi->sendRequest('cms.menuitems.listing', [
            'method' => 'cms.menuitems.listing',
            'site_id' => $siteId,
            'include_subsites' => true,
        ]);

        if (! is_array($menus) || array_key_exists('error', $menus)) {
            return ['menus' => 0];
        }

        $this->store->upsertMenus($siteId, $menus);
        $this->store->recordSyncState('menus', ['menus' => count($menus)]);

        return ['menus' => count($menus)];
    }

    /**
     * Sync all promotions belonging to the site plus any discovered cross-site promo groups.
     *
     * @param  array<int>  $extraGroupIds
     * @return array{items: int, groups: int}
     */
    public function syncPromotions(int $siteId, array $extraGroupIds = [], ?string $since = null): array
    {
        $groupsResponse = $this->wsuApi->sendRequest('cms.promotiongroup.listing', [
            'method' => 'cms.promotiongroup.listing',
            'site_id' => $siteId,
            'include_subsites' => true,
            'is_active' => 1,
        ]);

        $siteGroupIds = is_array($groupsResponse['groups'] ?? null)
            ? array_map('intval', array_keys($groupsResponse['groups']))
            : [];

        $allGroupIds = array_values(array_unique(array_filter(array_merge($siteGroupIds, $extraGroupIds))));
        $totalItems = 0;

        foreach (array_chunk($allGroupIds, 25) as $chunk) {
            $params = [
                'method' => 'cms.promotions.listing',
                'promo_group_id' => implode('|', $chunk),
                'filename_url' => true,
                'is_active' => '1',
            ];
            if ($since !== null && $since !== '') {
                $params['updated_since'] = $since;
            }

            $response = $this->wsuApi->sendRequest('cms.promotions.listing', $params);
            if (is_array($response['promotions'] ?? null)) {
                $totalItems += $this->store->upsertPromotions($response['promotions']);
            }
        }

        $this->store->recordSyncState('promos', ['items' => $totalItems, 'groups' => count($allGroupIds)]);

        return ['items' => $totalItems, 'groups' => count($allGroupIds)];
    }

    /**
     * Pull and upsert a single promotion item or promotion group (used by promo.updated webhook).
     */
    public function syncPromo(?int $promoItemId = null, ?int $promoGroupId = null): int
    {
        if ($promoItemId !== null && $promoItemId > 0) {
            $response = $this->wsuApi->sendRequest('cms.promotions.info', [
                'method' => 'cms.promotions.info',
                'promo_item_id' => $promoItemId,
                'filename_url' => true,
                'is_active' => '1',
            ]);

            if (! is_array($response) || ! empty($response['error']) || empty($response['promotion'])) {
                $this->store->deletePromotion($promoItemId);

                return 0;
            }

            return $this->store->upsertPromotions([$response['promotion']]);
        }

        if ($promoGroupId !== null && $promoGroupId > 0) {
            $response = $this->wsuApi->sendRequest('cms.promotions.listing', [
                'method' => 'cms.promotions.listing',
                'promo_group_id' => $promoGroupId,
                'filename_url' => true,
                'is_active' => '1',
            ]);

            return is_array($response['promotions'] ?? null)
                ? $this->store->upsertPromotions($response['promotions'])
                : 0;
        }

        return 0;
    }

    public function deletePromo(int $promoItemId): void
    {
        $this->store->deletePromotion($promoItemId);
    }

    /**
     * Sync profile groups and bulk profiles for all discovered profile site IDs.
     *
     * @param  array<int>  $profileSiteIds
     * @return array{sites: int, profiles: int}
     */
    public function syncProfiles(array $profileSiteIds): array
    {
        $siteIds = array_values(array_unique(array_filter(array_map('intval', $profileSiteIds))));
        $totalProfiles = 0;

        foreach ($siteIds as $profileSiteId) {
            $this->wsuApi->nextRequestProduction();
            $groups = $this->wsuApi->sendRequest('profile.groups.listing', [
                'method' => 'profile.groups.listing',
                'site_id' => $profileSiteId,
            ]);

            if (is_array($groups) && ! array_key_exists('error', $groups)) {
                $this->store->upsertProfileGroups($profileSiteId, $groups);
            }

            $this->wsuApi->nextRequestProduction();
            $bulk = $this->wsuApi->sendRequest('profile.users.bulk', [
                'method' => 'profile.users.bulk',
                'site_id' => $profileSiteId,
                'include_courses' => true,
            ]);

            $profiles = [];
            if (is_array($bulk) && ! array_key_exists('error', $bulk) && isset($bulk['profiles'])) {
                $profiles = (array) $bulk['profiles'];
            } else {
                // Fallback when profile.users.bulk is not yet deployed on production API
                $this->wsuApi->nextRequestProduction();
                $listing = $this->wsuApi->sendRequest('profile.users.listing', [
                    'method' => 'profile.users.listing',
                    'site_id' => $profileSiteId,
                ]);

                if (is_array($listing) && ! array_key_exists('error', $listing)) {
                    foreach ($listing as $userId => $profile) {
                        if (! is_array($profile)) {
                            continue;
                        }

                        $accessid = strtolower(trim((string) ($profile['data']['AccessID'] ?? '')));
                        if ($accessid !== '') {
                            $this->wsuApi->nextRequestProduction();
                            $detail = $this->wsuApi->sendRequest('profile.users.view', [
                                'method' => 'profile.users.view',
                                'site_id' => $profileSiteId,
                                'accessid' => $accessid,
                                'include_courses' => 'true',
                            ]);

                            if (is_array($detail) && empty($detail['error']) && ! empty($detail['profiles'][$profileSiteId])) {
                                $profile = $detail['profiles'][$profileSiteId];
                                $profile['courses'] = $detail['courses'] ?? [];
                            }
                        }

                        $profile['user'] = $profile['user'] ?? ['user_id' => $userId];
                        $profiles[$userId] = $profile;
                    }
                }
            }

            foreach ($profiles as $profile) {
                $accessid = strtolower(trim((string) ($profile['data']['AccessID'] ?? '')));
                if ($accessid === '') {
                    continue;
                }

                $this->store->upsertProfile(
                    $profileSiteId,
                    $accessid,
                    (string) ($profile['data']['Last Name'] ?? ''),
                    (array) ($profile['groups'] ?? []),
                    $profile,
                );
                $totalProfiles++;
            }
        }

        $this->store->recordSyncState('profiles', ['sites' => count($siteIds), 'profiles' => $totalProfiles]);

        return ['sites' => count($siteIds), 'profiles' => $totalProfiles];
    }

    /**
     * Pull and upsert a single profile (used by profile.updated webhook).
     */
    public function syncProfile(int $siteId, string $accessid): bool
    {
        $this->wsuApi->nextRequestProduction();
        $response = $this->wsuApi->sendRequest('profile.users.view', [
            'method' => 'profile.users.view',
            'site_id' => $siteId,
            'accessid' => $accessid,
            'include_courses' => 'true',
        ]);

        if (! is_array($response) || ! empty($response['error']) || empty($response['profiles'][$siteId])) {
            $this->store->deleteProfile($siteId, $accessid);

            return false;
        }

        $profile = $response['profiles'][$siteId];
        $profile['courses'] = $response['courses'] ?? [];

        $this->store->upsertProfile(
            $siteId,
            $accessid,
            (string) ($profile['data']['Last Name'] ?? ''),
            (array) ($profile['groups'] ?? []),
            $profile,
        );

        return true;
    }

    public function deleteProfile(int $siteId, string $accessid): void
    {
        $this->store->deleteProfile($siteId, $accessid);
    }

    /**
     * Pre-hydrate ALL news articles and topics for discovered News application IDs.
     *
     * @param  array<int>  $applicationIds
     * @return array{articles: int, topics: int}
     */
    public function syncNews(array $applicationIds, ?string $since = null): array
    {
        $appIds = array_values(array_unique(array_filter(array_map('intval', $applicationIds))));
        $totalArticles = 0;
        $totalTopics = 0;

        foreach ($appIds as $appId) {
            $topicsResponse = $this->newsApi()->request('topics', [
                'application_ids' => $appId,
                'method' => 'topics',
            ]);

            if (is_array($topicsResponse) && ! empty($topicsResponse['data'])) {
                $this->store->upsertTopics($appId, $topicsResponse['data']);
                $totalTopics += count($topicsResponse['data']);
            }

            $page = 1;
            do {
                $params = [
                    'method' => 'articles',
                    'application_ids' => $appId,
                    'perPage' => 100,
                    'page' => $page,
                    'env' => config('app.env'),
                ];
                if ($since !== null && $since !== '') {
                    $params['updated_since'] = $since;
                }

                $response = $this->newsApi()->request('articles', $params);
                if (! is_array($response) || empty($response['data'])) {
                    break;
                }

                foreach ($response['data'] as $article) {
                    if (is_array($article)) {
                        $this->store->upsertArticle($appId, $article);
                        $totalArticles++;
                    }
                }

                $lastPage = (int) ($response['meta']['last_page'] ?? $page);
                $page++;
            } while ($page <= $lastPage);
        }

        $this->store->recordSyncState('news', ['articles' => $totalArticles, 'topics' => $totalTopics]);

        return ['articles' => $totalArticles, 'topics' => $totalTopics];
    }

    /**
     * Pull and upsert a single news article (used by news.updated webhook).
     */
    public function syncArticle(int $articleId, int $applicationId): bool
    {
        $response = $this->newsApi()->request('articles/'.$articleId, [
            'method' => 'articles/'.$articleId,
            'application_ids' => $applicationId,
        ]);

        if (! is_array($response) || empty($response['data']['id'])) {
            $this->store->deleteArticle($articleId);

            return false;
        }

        $this->store->upsertArticle($applicationId, $response['data']);

        return true;
    }

    public function deleteArticle(int $articleId): void
    {
        $this->store->deleteArticle($articleId);
    }

    /**
     * Sync calendar events (both listing and fulllisting) for discovered site IDs.
     *
     * @param  array<int>  $eventSiteIds
     * @return array{sites: int, events: int}
     */
    public function syncAllEvents(array $eventSiteIds): array
    {
        $siteIds = array_values(array_unique(array_filter(array_map('intval', $eventSiteIds))));
        $totalEvents = 0;

        foreach ($siteIds as $eventSiteId) {
            $totalEvents += $this->syncEvents($eventSiteId);
        }

        $this->store->recordSyncState('events', ['sites' => count($siteIds), 'events' => $totalEvents]);

        return ['sites' => count($siteIds), 'events' => $totalEvents];
    }

    public function syncEvents(int $siteId): int
    {
        $endDate = date('Y-m-d', strtotime('+6 month'));

        $this->wsuApi->nextRequestProduction();
        $listing = $this->wsuApi->sendRequest('calendar.events.listing', [
            'method' => 'calendar.events.listing',
            'site' => $siteId,
            'limit' => 50,
            'end_date' => $endDate,
        ]);

        $events = is_array($listing) && ! array_key_exists('error', $listing)
            ? (array) ($listing['events'] ?? [])
            : [];
        $this->store->upsertEvents($siteId, 'listing', $events);

        $this->wsuApi->nextRequestProduction();
        $fullListing = $this->wsuApi->sendRequest('calendar.events.fulllisting', [
            'method' => 'calendar.events.fulllisting',
            'site' => $siteId,
            'limit' => 50,
            'end_date' => $endDate,
        ]);

        $fullEvents = is_array($fullListing) && ! array_key_exists('error', $fullListing)
            ? (array) ($fullListing['events'] ?? [])
            : [];
        $this->store->upsertEvents($siteId, 'fulllisting', $fullEvents);

        return count($events);
    }

    /**
     * Inspect config/base.php and all synced pages to discover cross-site promo groups,
     * profile sites, news applications, and calendar sites.
     *
     * @return array{promo_group_ids: array<int>, profile_site_ids: array<int>, news_application_ids: array<int>, event_site_ids: array<int>}
     */
    public function discoverDependencies(int $siteId, array $siteRecord = []): array
    {
        $promoGroupIds = [];
        $profileSiteIds = [$siteId];
        $newsAppIds = [];
        $eventSiteIds = [$siteId];

        if (! empty($siteRecord['profile_site_id'])) {
            $profileSiteIds[] = (int) $siteRecord['profile_site_id'];
        }
        if (! empty($siteRecord['news_application_id'])) {
            $newsAppIds[] = (int) $siteRecord['news_application_id'];
        }
        if (! empty(config('base.profile.site_id'))) {
            $profileSiteIds[] = (int) config('base.profile.site_id');
        }

        // Global promo groups from config/base.php
        foreach ((array) config('base.global.all.promos', []) as $promo) {
            if (! empty($promo['id']) && is_numeric($promo['id'])) {
                $promoGroupIds[] = (int) $promo['id'];
            }
        }
        foreach ((array) config('base.global.sites', []) as $siteConfig) {
            foreach ((array) ($siteConfig['promos'] ?? []) as $promo) {
                if (! empty($promo['id']) && is_numeric($promo['id'])) {
                    $promoGroupIds[] = (int) $promo['id'];
                }
            }
        }

        // Scan every synced page's custom fields and site metadata
        foreach ($this->store->allActivePages() as $page) {
            if (! empty($page['site']['id'])) {
                $eventSiteIds[] = (int) $page['site']['id'];
                $profileSiteIds[] = (int) $page['site']['id'];
            }
            if (! empty($page['site']['news']['application_id'])) {
                $newsAppIds[] = (int) $page['site']['news']['application_id'];
            }

            foreach ((array) ($page['data'] ?? []) as $field => $value) {
                if (! is_string($value)) {
                    continue;
                }

                if ($field === 'profile_site_id' && is_numeric(trim($value))) {
                    $profileSiteIds[] = (int) trim($value);
                }

                if (Str::startsWith($field, 'modular-')) {
                    $cleaned = preg_replace('/\s*\R\s*/', '', $value);
                    $cleaned = preg_replace('/,}/', '}', (string) $cleaned);
                    $decoded = json_decode((string) $cleaned, true);

                    if (is_array($decoded) && ! empty($decoded['id']) && is_numeric($decoded['id'])) {
                        $id = (int) $decoded['id'];
                        if (Str::contains($field, 'news')) {
                            $newsAppIds[] = $id;
                        } elseif (Str::contains($field, 'events')) {
                            $eventSiteIds[] = $id;
                        } else {
                            $promoGroupIds[] = $id;
                        }
                    } elseif (is_numeric(trim($value)) && ! Str::contains($field, ['news', 'events'])) {
                        $promoGroupIds[] = (int) trim($value);
                    }
                }
            }
        }

        return [
            'promo_group_ids' => array_values(array_unique(array_filter($promoGroupIds))),
            'profile_site_ids' => array_values(array_unique(array_filter($profileSiteIds))),
            'news_application_ids' => array_values(array_unique(array_filter($newsAppIds))),
            'event_site_ids' => array_values(array_unique(array_filter($eventSiteIds))),
        ];
    }
}
