<?php

namespace App\Console\Commands;

use Illuminate\Cache\Repository;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('redis:clear {area? : Optional cache area prefix to clear (e.g. cms.promotions, cms.menuitems, profile, articles, calendar)} {--include-stale : Also delete stale fallback keys}')]
#[Description('Clean out the REDIS cache for the site cache prefix')]
class RedisClear extends Command
{
    protected $cache;

    /**
     * Construct the RedisClear instance.
     */
    public function __construct(Repository $cache)
    {
        parent::__construct();

        $this->cache = $cache;
    }

    /**
     * Delete the keys from REDIS which match the database.redis.options.prefix config value.
     */
    public function handle(): void
    {
        $redis = $this->cache->getStore()->getRedis();
        $prefix = (string) config('database.redis.options.prefix');
        $area = $this->argument('area');
        $include_stale = (bool) $this->option('include-stale');

        $patterns = $area !== null ? [$area.'.*'] : ['*'];
        if ($area !== null && $include_stale) {
            $patterns[] = 'stale_'.$area.'.*';
        }

        $num_deleted_keys = 0;

        foreach ($patterns as $pattern) {
            $keys = $redis->keys($pattern);
            foreach ((array) $keys as $key) {
                $unprefixed = preg_replace('/^'.preg_quote($prefix, '/').'/', '', $key);

                if (! $include_stale && str_starts_with((string) $unprefixed, 'stale_')) {
                    continue;
                }

                $num_deleted_keys += $redis->del($unprefixed);
            }
        }

        $this->info(!empty($num_deleted_keys) ? 'The number of keys deleted: '.$num_deleted_keys : 'No keys found to delete');
    }
}
