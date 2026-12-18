<?php

namespace Tests\Unit\Support;

use App\Services\ApiCallCounter;
use App\Support\TrackedNews;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class TrackedNewsTest extends TestCase
{
    #[Test]
    public function it_normalizes_relative_cache_paths_to_absolute_app_paths(): void
    {
        $this->assertSame(
            rtrim(base_path('storage/app/newsapi'), '/').'/',
            TrackedNews::resolveCacheDir('../storage/app/newsapi/')
        );

        $this->assertSame(
            rtrim(base_path('storage/app/newsapi'), '/').'/',
            TrackedNews::resolveCacheDir('storage/app/newsapi')
        );

        $this->assertSame(
            '/var/cache/newsapi/',
            TrackedNews::resolveCacheDir('/var/cache/newsapi')
        );

        $this->assertSame('', TrackedNews::resolveCacheDir(''));
    }

    #[Test]
    public function it_constructs_with_parent_relative_cache_path_without_escaping_base_path(): void
    {
        $previous = getenv('NEWS_API_CACHE');
        putenv('NEWS_API_CACHE=../storage/app/newsapi/');

        try {
            $news = new TrackedNews(new ApiCallCounter());
            $ref = new \ReflectionProperty($news, 'payload_dir');
            $ref->setAccessible(true);

            $this->assertSame(
                rtrim(base_path('storage/app/newsapi'), '/').'/',
                $ref->getValue($news)
            );

            // Explicit config array with relative cache path is also normalized
            $explicit = new TrackedNews(new ApiCallCounter(), [
                'key' => 'test',
                'cache' => '../storage/app/newsapi/',
                'endpoint' => '',
            ]);
            $this->assertSame(
                rtrim(base_path('storage/app/newsapi'), '/').'/',
                $ref->getValue($explicit)
            );
        } finally {
            putenv($previous === false ? 'NEWS_API_CACHE' : 'NEWS_API_CACHE='.$previous);
        }
    }
}
