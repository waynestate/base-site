<?php

namespace App\Console\Commands;

use App\Services\ContentStore;
use App\Services\ContentSyncService;
use Illuminate\Console\Command;

class ContentSync extends Command
{
    protected $signature = 'content:sync
        {--site= : CMS site_id to sync (defaults to CONTENT_SITE_ID)}
        {--since= : Incremental sync datetime (or "auto" to use last recorded sync time)}
        {--only= : Comma-separated subset of areas: pages,menus,promos,profiles,news,events}
        {--no-sitemap : Skip regenerating sitemap.xml}';

    protected $description = 'Hydrate or incrementally sync CMS pages, menus, promos, profiles, news, and events into the local content store';

    public function handle(ContentSyncService $sync, ContentStore $store): int
    {
        $siteId = $this->option('site') !== null
            ? (int) $this->option('site')
            : config('content.site_id');

        if (empty($siteId)) {
            $this->error('Missing site_id. Pass --site=<id> or set CONTENT_SITE_ID in .env.');

            return self::FAILURE;
        }

        // Ensure SQLite file exists if using file-backed SQLite
        $connection = config('content.connection', config('database.default', 'sqlite'));
        $dbPath = config("database.connections.{$connection}.database");
        if ($connection === 'sqlite' && is_string($dbPath) && $dbPath !== ':memory:' && ! file_exists($dbPath)) {
            $dir = dirname($dbPath);
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            touch($dbPath);
        }

        $this->callSilently('migrate', ['--force' => true]);

        $since = $this->option('since');
        if ($since === 'auto') {
            $state = $store->getSyncState('full');
            $since = $state['last_synced_at'] ?? null;
        }

        $onlyOption = $this->option('only');
        $only = is_string($onlyOption) && trim($onlyOption) !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $onlyOption))))
            : null;

        $this->info(sprintf(
            'Syncing site %d%s...',
            $siteId,
            $since ? " (since {$since})" : ' (full hydration)'
        ));

        $result = $sync->syncSite($siteId, $since, $only, ! $this->option('no-sitemap'));

        $rows = [];
        foreach ($result['stats'] as $area => $areaStats) {
            $rows[] = [$area, json_encode($areaStats)];
        }

        $this->table(['Area', 'Result'], $rows);
        $this->info(sprintf('Completed in %sms.', $result['elapsed_ms']));

        return self::SUCCESS;
    }
}
