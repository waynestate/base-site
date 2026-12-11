<?php

namespace App\Services;

use App\Traits\FiltersExpiredItems;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ContentStore
{
    use FiltersExpiredItems;

    protected function db(): ConnectionInterface
    {
        return DB::connection(config('content.connection', config('database.default', 'sqlite')));
    }

    public function normalizePath(string $path): string
    {
        $trimmed = trim($path, '/');

        return $trimmed === '' || $trimmed === 'index' ? '/' : $trimmed;
    }

    public function upsertPage(
        int $pageId,
        int $siteId,
        string $path,
        string $controller,
        string $title,
        bool $isActive,
        bool $includeInSitemap,
        array $payload,
        ?string $sourceUpdatedAt = null,
    ): void {
        $this->db()->table('content_pages')->updateOrInsert(
            ['page_id' => $pageId],
            [
                'site_id' => $siteId,
                'path' => $this->normalizePath($path),
                'controller' => $controller,
                'title' => $title,
                'is_active' => $isActive,
                'include_in_sitemap' => $includeInSitemap,
                'payload' => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'source_updated_at' => $this->parseDateTime($sourceUpdatedAt),
                'synced_at' => Carbon::now(),
            ]
        );
    }

    public function deletePage(int $pageId): void
    {
        $this->db()->table('content_pages')->where('page_id', $pageId)->delete();
    }

    /**
     * @param  array<int>  $keepPageIds
     */
    public function prunePagesNotIn(array $keepPageIds): int
    {
        if (empty($keepPageIds)) {
            return 0;
        }

        return $this->db()->table('content_pages')
            ->whereNotIn('page_id', $keepPageIds)
            ->delete();
    }

    public function findPageByPath(string $path): ?array
    {
        $row = $this->db()->table('content_pages')
            ->where('path', $this->normalizePath($path))
            ->where('is_active', true)
            ->first();

        if ($row === null) {
            return null;
        }

        $decoded = json_decode((string) $row->payload, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allActivePages(): array
    {
        return $this->db()->table('content_pages')
            ->where('is_active', true)
            ->get()
            ->map(fn ($row) => json_decode((string) $row->payload, true))
            ->filter(fn ($payload) => is_array($payload))
            ->values()
            ->all();
    }

    public function upsertMenus(int $siteId, array $menus): void
    {
        $this->db()->table('content_menus')->updateOrInsert(
            ['site_id' => $siteId],
            [
                'payload' => json_encode($menus, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'synced_at' => Carbon::now(),
            ]
        );
    }

    public function getMenus(int $siteId): array
    {
        $row = $this->db()->table('content_menus')->where('site_id', $siteId)->first();

        if ($row === null) {
            return [];
        }

        $decoded = json_decode((string) $row->payload, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<int|string, mixed>  $items
     */
    public function upsertPromotions(array $items): int
    {
        $count = 0;
        $now = Carbon::now();

        foreach ($items as $item) {
            if (! is_array($item) || empty($item['promo_item_id'])) {
                continue;
            }

            $this->db()->table('content_promotions')->updateOrInsert(
                ['promo_item_id' => (int) $item['promo_item_id']],
                [
                    'promo_group_id' => (int) ($item['promo_group_id'] ?? 0),
                    'site_id' => isset($item['wcs_act_id']) ? (int) $item['wcs_act_id'] : (isset($item['site']['site_id']) ? (int) $item['site']['site_id'] : null),
                    'is_active' => (bool) ($item['is_active'] ?? true),
                    'start_at' => $this->parseDateTime($item['start_date'] ?? null),
                    'end_at' => $this->parseDateTime($item['end_date'] ?? null),
                    'display_end_at' => $this->parseDateTime($item['display_end_date'] ?? null),
                    'display_order' => (int) ($item['display_order'] ?? 0),
                    'payload' => json_encode($item, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    'synced_at' => $now,
                ]
            );
            $count++;
        }

        return $count;
    }

    public function deletePromotion(int $promoItemId): void
    {
        $this->db()->table('content_promotions')->where('promo_item_id', $promoItemId)->delete();
    }

    /**
     * @param  array<int|string>  $groupIds
     * @return array<int, array<string, mixed>>
     */
    public function getPromotionsByGroupIds(array $groupIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $groupIds))));
        if (empty($ids)) {
            return [];
        }

        $now = Carbon::now();
        $rows = $this->db()->table('content_promotions')
            ->whereIn('promo_group_id', $ids)
            ->where('is_active', true)
            ->where(function ($query) use ($now) {
                $query->whereNull('start_at')->orWhere('start_at', '<=', $now);
            })
            ->where(function ($query) use ($now) {
                $query->whereNull('end_at')->orWhere('end_at', '>=', $now);
            })
            ->orderBy('display_order')
            ->get();

        $promotions = [];
        foreach ($rows as $row) {
            $decoded = json_decode((string) $row->payload, true);
            if (is_array($decoded) && ! $this->isExpired($decoded, ['end_date', 'display_end_date'])) {
                $promotions[(int) $row->promo_item_id] = $decoded;
            }
        }

        return $promotions;
    }

    public function findActivePromotion(int $promoItemId): ?array
    {
        $now = Carbon::now();
        $row = $this->db()->table('content_promotions')
            ->where('promo_item_id', $promoItemId)
            ->where('is_active', true)
            ->where(function ($query) use ($now) {
                $query->whereNull('start_at')->orWhere('start_at', '<=', $now);
            })
            ->where(function ($query) use ($now) {
                $query->whereNull('end_at')->orWhere('end_at', '>=', $now);
            })
            ->first();

        if ($row === null) {
            return null;
        }

        $decoded = json_decode((string) $row->payload, true);
        if (! is_array($decoded) || $this->isExpired($decoded, ['end_date', 'display_end_date'])) {
            return null;
        }

        return $decoded;
    }

    public function upsertProfileGroups(int $siteId, array $groupsPayload): void
    {
        $this->db()->table('content_profile_groups')->updateOrInsert(
            ['site_id' => $siteId],
            [
                'payload' => json_encode($groupsPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'synced_at' => Carbon::now(),
            ]
        );
    }

    public function getProfileGroups(int $siteId): array
    {
        $row = $this->db()->table('content_profile_groups')->where('site_id', $siteId)->first();

        if ($row === null) {
            return ['results' => []];
        }

        $decoded = json_decode((string) $row->payload, true);

        return is_array($decoded) ? $decoded : ['results' => []];
    }

    public function upsertProfile(
        int $siteId,
        string $accessid,
        string $lastName,
        array $groups,
        array $payload,
    ): void {
        $this->db()->table('content_profiles')->updateOrInsert(
            [
                'site_id' => $siteId,
                'accessid' => strtolower(trim($accessid)),
            ],
            [
                'last_name' => $lastName,
                'groups' => json_encode($groups, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'payload' => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'synced_at' => Carbon::now(),
            ]
        );
    }

    public function deleteProfile(int $siteId, string $accessid): void
    {
        $this->db()->table('content_profiles')
            ->where('site_id', $siteId)
            ->where('accessid', strtolower(trim($accessid)))
            ->delete();
    }

    /**
     * @param  array<int|string>|null  $groupIds
     * @return array<int|string, array<string, mixed>>
     */
    public function getProfiles(int $siteId, ?array $groupIds = null): array
    {
        $rows = $this->db()->table('content_profiles')
            ->where('site_id', $siteId)
            ->orderBy('last_name')
            ->get();

        $filterGroupIds = $groupIds !== null
            ? array_values(array_filter(array_map('strval', $groupIds), fn ($id) => $id !== ''))
            : null;

        $profiles = [];
        foreach ($rows as $row) {
            $decoded = json_decode((string) $row->payload, true);
            if (! is_array($decoded)) {
                continue;
            }

            if ($filterGroupIds !== null && ! empty($filterGroupIds)) {
                $profileGroups = array_map('strval', array_keys((array) ($decoded['groups'] ?? [])));
                if (empty(array_intersect($filterGroupIds, $profileGroups))) {
                    continue;
                }
            }

            $key = $decoded['user']['user_id'] ?? $row->accessid;
            $profiles[$key] = $decoded;
        }

        return $profiles;
    }

    public function findProfile(int $siteId, string $accessid): ?array
    {
        $row = $this->db()->table('content_profiles')
            ->where('site_id', $siteId)
            ->where('accessid', strtolower(trim($accessid)))
            ->first();

        if ($row === null) {
            return null;
        }

        $decoded = json_decode((string) $row->payload, true);

        return is_array($decoded) ? $decoded : null;
    }

    public function upsertTopics(int $applicationId, array $topics): void
    {
        $now = Carbon::now();

        foreach ($topics as $topic) {
            if (! is_array($topic) || empty($topic['slug'])) {
                continue;
            }

            $this->db()->table('content_topics')->updateOrInsert(
                [
                    'application_id' => $applicationId,
                    'slug' => (string) $topic['slug'],
                ],
                [
                    'topic_id' => (int) ($topic['topic_id'] ?? $topic['id'] ?? 0),
                    'name' => (string) ($topic['name'] ?? ''),
                    'payload' => json_encode($topic, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    'synced_at' => $now,
                ]
            );
        }
    }

    /**
     * @param  array<int|string>  $applicationIds
     * @return array<int, array<string, mixed>>
     */
    public function getTopics(array $applicationIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $applicationIds))));
        if (empty($ids)) {
            return [];
        }

        return $this->db()->table('content_topics')
            ->whereIn('application_id', $ids)
            ->orderBy('name')
            ->get()
            ->map(fn ($row) => json_decode((string) $row->payload, true))
            ->filter(fn ($payload) => is_array($payload))
            ->values()
            ->all();
    }

    public function findTopicBySlug(string $slug): ?array
    {
        $row = $this->db()->table('content_topics')->where('slug', $slug)->first();

        if ($row === null) {
            return null;
        }

        $decoded = json_decode((string) $row->payload, true);

        return is_array($decoded) ? $decoded : null;
    }

    public function upsertArticle(int $applicationId, array $article): void
    {
        if (empty($article['id'])) {
            return;
        }

        $topicIds = collect($article['topics'] ?? [])
            ->map(fn ($topic) => (int) ($topic['topic_id'] ?? $topic['id'] ?? 0))
            ->filter()
            ->values()
            ->all();

        $facultyAccessIds = collect($article['faculty'] ?? [])
            ->map(fn ($member) => strtolower((string) ($member['accessid'] ?? '')))
            ->filter()
            ->values()
            ->all();

        $this->db()->table('content_articles')->updateOrInsert(
            ['article_id' => (int) $article['id']],
            [
                'application_id' => $applicationId > 0 ? $applicationId : (int) ($article['application_id'] ?? 0),
                'permalink' => (string) ($article['permalink'] ?? ''),
                'article_date' => $this->parseDateTime($article['article_date'] ?? null),
                'expired_at' => $this->parseDateTime($article['expired_date'] ?? null),
                'topics' => json_encode($topicIds),
                'faculty_accessids' => json_encode($facultyAccessIds),
                'payload' => json_encode($article, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'source_updated_at' => $this->parseDateTime($article['updated_at'] ?? null),
                'synced_at' => Carbon::now(),
            ]
        );
    }

    public function deleteArticle(int $articleId): void
    {
        $this->db()->table('content_articles')->where('article_id', $articleId)->delete();
    }

    /**
     * @param  array<int|string>  $applicationIds
     * @param  array<int|string>  $topicIds
     * @return array<string, mixed>
     */
    public function getArticles(array $applicationIds, int $limit = 5, int $page = 1, array $topicIds = []): array
    {
        $appIds = array_values(array_unique(array_filter(array_map('intval', $applicationIds))));
        if (empty($appIds)) {
            return [];
        }

        $now = Carbon::now();
        $rows = $this->db()->table('content_articles')
            ->where(function ($query) use ($now) {
                $query->whereNull('expired_at')->orWhere('expired_at', '>', $now);
            })
            ->orderByDesc('article_date')
            ->orderByDesc('article_id')
            ->get();

        $wantedTopics = array_values(array_unique(array_filter(array_map('intval', $topicIds))));
        $filtered = [];

        foreach ($rows as $row) {
            if (! empty($wantedTopics)) {
                $rowTopics = json_decode((string) $row->topics, true) ?: [];
                if (empty(array_intersect($wantedTopics, $rowTopics))) {
                    continue;
                }
            }

            $decoded = json_decode((string) $row->payload, true);
            if (! is_array($decoded)) {
                continue;
            }

            if (! $this->articleMatchesApplications((int) $row->application_id, $decoded, $appIds)) {
                continue;
            }

            $filtered[] = $decoded;
        }

        $total = count($filtered);
        $perPage = max(1, $limit);
        $currentPage = max(1, $page);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $slice = array_slice($filtered, ($currentPage - 1) * $perPage, $perPage);

        return [
            'data' => $slice,
            'meta' => [
                'current_page' => $currentPage,
                'last_page' => $lastPage,
                'per_page' => $perPage,
                'total' => $total,
            ],
        ];
    }

    /**
     * @param  array<int|string>  $applicationIds
     */
    public function findArticle(int $articleId, array $applicationIds = []): ?array
    {
        $now = Carbon::now();
        $row = $this->db()->table('content_articles')
            ->where('article_id', $articleId)
            ->where(function ($q) use ($now) {
                $q->whereNull('expired_at')->orWhere('expired_at', '>', $now);
            })
            ->first();

        if ($row === null) {
            return null;
        }

        $decoded = json_decode((string) $row->payload, true);
        if (! is_array($decoded)) {
            return null;
        }

        $appIds = array_values(array_unique(array_filter(array_map('intval', $applicationIds))));
        if (! empty($appIds) && ! $this->articleMatchesApplications((int) $row->application_id, $decoded, $appIds)) {
            return null;
        }

        return $decoded;
    }

    /**
     * Check whether an article belongs to any of the requested News application IDs
     * (either directly or via cross-promoted applications).
     *
     * @param  array<string, mixed>  $decoded
     * @param  array<int>  $wantedAppIds
     */
    protected function articleMatchesApplications(int $storedAppId, array $decoded, array $wantedAppIds): bool
    {
        if (in_array($storedAppId, $wantedAppIds, true)) {
            return true;
        }

        if (! empty($decoded['application_id']) && in_array((int) $decoded['application_id'], $wantedAppIds, true)) {
            return true;
        }

        foreach ((array) ($decoded['applications'] ?? []) as $app) {
            if (is_array($app) && ! empty($app['id']) && in_array((int) $app['id'], $wantedAppIds, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getFacultyArticles(string $accessid, int $limit = 10): array
    {
        $needle = strtolower(trim($accessid));
        if ($needle === '') {
            return [];
        }

        $now = Carbon::now();
        $rows = $this->db()->table('content_articles')
            ->where(function ($q) use ($now) {
                $q->whereNull('expired_at')->orWhere('expired_at', '>', $now);
            })
            ->orderByDesc('article_date')
            ->get();

        $results = [];
        foreach ($rows as $row) {
            $faculty = json_decode((string) $row->faculty_accessids, true) ?: [];
            if (! in_array($needle, $faculty, true)) {
                continue;
            }

            $decoded = json_decode((string) $row->payload, true);
            if (is_array($decoded)) {
                $results[] = $decoded;
                if (count($results) >= $limit) {
                    break;
                }
            }
        }

        return $results;
    }

    public function upsertEvents(int $siteId, string $listingType, array $events): void
    {
        $this->db()->table('content_events')->updateOrInsert(
            [
                'site_id' => $siteId,
                'listing_type' => $listingType,
            ],
            [
                'payload' => json_encode($events, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'synced_at' => Carbon::now(),
            ]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getEvents(int $siteId, string $listingType = 'listing'): array
    {
        $row = $this->db()->table('content_events')
            ->where('site_id', $siteId)
            ->where('listing_type', $listingType)
            ->first();

        if ($row === null) {
            return [];
        }

        $decoded = json_decode((string) $row->payload, true);

        return is_array($decoded) ? $decoded : [];
    }

    public function recordSyncState(string $area, array $stats = []): void
    {
        $this->db()->table('content_sync_state')->updateOrInsert(
            ['area' => $area],
            [
                'last_synced_at' => Carbon::now(),
                'stats' => json_encode($stats, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            ]
        );
    }

    public function getSyncState(string $area): ?array
    {
        $row = $this->db()->table('content_sync_state')->where('area', $area)->first();
        if ($row === null) {
            return null;
        }

        return [
            'area' => $row->area,
            'last_synced_at' => (string) $row->last_synced_at,
            'stats' => json_decode((string) $row->stats, true) ?: [],
        ];
    }

    /**
     * Build sitemap entries from all active, non-expired content in the local store.
     *
     * @return array<int, array{loc: string, lastmod: string|null}>
     */
    public function getSitemapEntries(string $baseUrl, ?string $newsRoutePath = null): array
    {
        $base = rtrim($baseUrl, '/');
        $entries = [];
        $now = Carbon::now();

        // Active CMS pages marked for sitemap inclusion
        $pages = $this->db()->table('content_pages')
            ->where('is_active', true)
            ->where('include_in_sitemap', true)
            ->orderBy('path')
            ->get();

        foreach ($pages as $page) {
            $loc = $page->path === '/' ? $base.'/' : $base.'/'.ltrim((string) $page->path, '/');
            $entries[] = [
                'loc' => $loc,
                'lastmod' => $page->source_updated_at ? Carbon::parse($page->source_updated_at)->toAtomString() : null,
            ];
        }

        // Active profiles
        $profiles = $this->db()->table('content_profiles')
            ->orderBy('accessid')
            ->get();

        foreach ($profiles as $profile) {
            $entries[] = [
                'loc' => $base.'/profile/'.strtolower((string) $profile->accessid),
                'lastmod' => $profile->synced_at ? Carbon::parse($profile->synced_at)->toAtomString() : null,
            ];
        }

        // Non-expired news articles
        $routeTemplate = $newsRoutePath ?: '/'.config('base.news_view_route', 'news').'/{$permalink}-{$id}';
        $articles = $this->db()->table('content_articles')
            ->where(function ($q) use ($now) {
                $q->whereNull('expired_at')->orWhere('expired_at', '>', $now);
            })
            ->orderByDesc('article_date')
            ->get();

        foreach ($articles as $article) {
            $articlePath = str_replace(
                ['{$permalink}', '{$id}'],
                [(string) $article->permalink, (string) $article->article_id],
                $routeTemplate
            );
            $entries[] = [
                'loc' => $base.'/'.ltrim($articlePath, '/'),
                'lastmod' => $article->source_updated_at
                    ? Carbon::parse($article->source_updated_at)->toAtomString()
                    : ($article->article_date ? Carbon::parse($article->article_date)->toAtomString() : null),
            ];
        }

        // Active non-expired individual promo views
        $promos = $this->db()->table('content_promotions')
            ->where('is_active', true)
            ->where(function ($query) use ($now) {
                $query->whereNull('start_at')->orWhere('start_at', '<=', $now);
            })
            ->where(function ($query) use ($now) {
                $query->whereNull('end_at')->orWhere('end_at', '>=', $now);
            })
            ->orderBy('promo_item_id')
            ->get();

        foreach ($promos as $promo) {
            $decoded = json_decode((string) $promo->payload, true);
            if (! is_array($decoded) || $this->isExpired($decoded, ['end_date', 'display_end_date'])) {
                continue;
            }
            $slug = Str::slug((string) ($decoded['title'] ?? 'item')) ?: 'item';
            $entries[] = [
                'loc' => $base.'/view/'.$slug.'-'.$promo->promo_item_id,
                'lastmod' => $promo->synced_at ? Carbon::parse($promo->synced_at)->toAtomString() : null,
            ];
        }

        return $entries;
    }

    protected function parseDateTime(mixed $value): ?Carbon
    {
        if (empty($value) || ! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || str_starts_with($trimmed, '0000-00-00')) {
            return null;
        }

        try {
            return Carbon::parse($trimmed);
        } catch (\Throwable) {
            return null;
        }
    }
}
