<?php

namespace Tests\Unit\Repositories;

use App\Repositories\ModularPageRepository;
use Contracts\Repositories\ArticleRepositoryContract;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class NewsFeatureGridSourceTest extends TestCase
{
    #[Test]
    public function news_manager_is_the_default_source_and_supports_news_ids(): void
    {
        foreach ([[], ['news_id' => 456], ['id' => 789], ['promo_id' => 456], ['news_id' => 456, 'id' => 789]] as $options) {
            $this->mock(ArticleRepositoryContract::class, function (MockInterface $article) use ($options) {
                $article->shouldReceive('listing')->once()
                    ->with($options['news_id'] ?? $options['id'] ?? 123, 8, 1, [])
                    ->andReturn(['articles' => ['data' => [['title' => 'News Manager story']], 'meta' => []]]);
            });
            $repository = app(ModularPageRepository::class);
            $parsed = $repository->parseComponentJSON(['data' => [
                'modular-news-feature-grid-1' => json_encode($options + ['limit' => 8]),
            ]]);
            $this->assertSame([], $parsed['group_reference']);
            $result = $repository->configureComponents($parsed, [], ['site' => ['news' => ['application_id' => 123]]]);
            $this->assertSame('News Manager story', $result['news-feature-grid-1']['data'][0]['title']);
        }
    }

}
