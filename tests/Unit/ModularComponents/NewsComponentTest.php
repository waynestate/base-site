<?php

namespace Tests\Unit\ModularComponents;

use App\ModularComponents\NewsComponent;
use Contracts\Repositories\ArticleRepositoryContract;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class NewsComponentTest extends TestCase
{
    #[Test]
    public function news_component_fetches_articles_with_defaults(): void
    {
        $articleRepo = Mockery::mock(ArticleRepositoryContract::class);
        $articleRepo->shouldReceive('listing')
            ->with(7, 4, 1, [])
            ->once()
            ->andReturn([
                'articles' => [
                    'data' => [['title' => 'Story 1']],
                    'meta' => ['total' => 1],
                ],
            ]);

        $component = new NewsComponent($articleRepo);

        $result = $component->resolve('news-row-1', [
            'filename' => 'news-row',
        ], [
            'site' => [
                'news' => ['application_id' => 7],
            ],
        ]);

        $this->assertEquals([['title' => 'Story 1']], $result['data']);
        $this->assertEquals(['total' => 1], $result['meta']);
        $this->assertEquals('News', $result['component']['heading']);
        $this->assertEquals(config('base.news_listing_route'), $result['component']['news_route']);
    }

    #[Test]
    public function news_component_filters_featured_articles(): void
    {
        $articleRepo = Mockery::mock(ArticleRepositoryContract::class);
        $articleRepo->shouldReceive('listing')
            ->with(9, 50, 1, ['science'])
            ->once()
            ->andReturn([
                'articles' => [
                    'data' => [
                        ['title' => 'Regular', 'featured' => ['featured' => 0]],
                        ['title' => 'Featured 1', 'featured' => ['featured' => 1]],
                        ['title' => 'Featured 2', 'featured' => ['featured' => 1]],
                    ],
                    'meta' => [],
                ],
            ]);

        $component = new NewsComponent($articleRepo);

        $result = $component->resolve('news-featured-column-1', [
            'filename' => 'news-featured-column',
            'news_id' => 9,
            'featured' => true,
            'limit' => 1,
            'topics' => ['science'],
            'heading' => 'Top Stories',
        ], [
            'site' => ['news' => ['application_id' => 1]],
        ]);

        $this->assertCount(1, $result['data']);
        $this->assertEquals('Featured 1', array_values($result['data'])[0]['title']);
        $this->assertEquals('Top Stories', $result['component']['heading']);
    }
}
