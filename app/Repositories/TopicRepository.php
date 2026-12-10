<?php

namespace App\Repositories;

use Contracts\Repositories\TopicRepositoryContract;
use Illuminate\Cache\Repository;
use Waynestate\Api\News;
use App\Traits\StaleCache;

class TopicRepository implements TopicRepositoryContract
{
    use StaleCache;

    /** @var News */
    protected $newsApi;

    /** @var Repository */
    protected $cache;

    /**
     * Construct the repository.
     */
    public function __construct(News $newsApi, Repository $cache)
    {
        $this->newsApi = $newsApi;
        $this->cache = $cache;
    }

    /**
     * {@inheritdoc}
     */
    public function listing(int|array $application_ids, $subsite_folder = null): array
    {
        $params = [
            'application_ids' => $application_ids,
            'method' => 'topics',
        ];

        if (using_local_content()) {
            $appIds = is_array($application_ids) ? $application_ids : [$application_ids];
            $topics['topics'] = ['data' => app(\App\Services\ContentStore::class)->getTopics($appIds)];
        } else {
            // Cache the raw response only, and let failures reach rememberWithFallback (don't catch them in here) so it falls back to the last good copy instead of caching no topics
            // The key changed from newsroom-topics when the URLs moved out of the cache, so old copies that already have "All topics" aren't used
            $topics['topics'] = $this->rememberWithFallback('articles.newsroom-topics-raw'.md5(serialize($params)), $this->cacheTtl('articles'), function () use ($params) {
                return $this->newsApi->request($params['method'], $params);
            }, [], function ($value) {
                // The news API returns false instead of throwing for some failures
                return is_array($value);
            });
        }

        // Build the URLs on every request so they use the current subsite folder
        if (! empty($topics['topics']['data'])) {
            $all_topics = [
                'topic_id' => '0',
                'name' => 'All topics',
                'slug' => '',
                'url' => '/'.(! empty($subsite_folder) ? $subsite_folder : '').config('base.news_listing_route'),
            ];

            $topics['topics']['data'] = collect($topics['topics']['data'])->map(function ($topic) use ($subsite_folder) {
                $topic['url'] = '/'.(! empty($subsite_folder) ? $subsite_folder : '').config('base.news_listing_route').'/'.config('base.news_topic_route').'/'.$topic['slug'];

                return $topic;
            })->prepend($all_topics)->toArray();
        }

        return $topics;
    }

    /**
     * {@inheritdoc}
     */
    public function find(string $slug): array
    {
        if (using_local_content()) {
            $found = app(\App\Services\ContentStore::class)->findTopicBySlug($slug);

            return [
                'topic' => $found !== null ? ['data' => $found] : [],
            ];
        }

        $params = [
            'method' => 'topic/'.$slug,
        ];

        $topic['topic'] = $this->rememberWithFallback('articles.'.$params['method'].md5(serialize($params)), $this->cacheTtl('articles'), function () use ($params) {
            return $this->newsApi->request($params['method'], $params);
        }, [], function ($value) {
            // The news API returns false instead of throwing for some failures
            return is_array($value);
        });

        return $topic;
    }

    /**
     * {@inheritdoc}
     */
    public function sortByLetter(array $topics): array
    {
        $sorted = [];

        // Sort topics by letter
        if (! empty($topics)) {
            foreach ($topics as $item) {
                $sorted[substr($item['name'], 0, 1)][] = $item;
            }

            ksort($sorted);
        }

        return $sorted;
    }

    /**
     * {@inheritdoc}
     */
    public function setSelected(array $topics, ?string $topic): array
    {
        return collect($topics)->map(function ($item) use ($topic) {
            if (! empty($topic)) {
                $item['selected'] = $item['slug'] === $topic ? true : false;
            } else {
                $item['selected'] = $item['slug'] === '' ? true : false;
            }

            return $item;
        })->toArray();
    }
}
