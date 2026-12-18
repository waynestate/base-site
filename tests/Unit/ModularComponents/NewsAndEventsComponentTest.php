<?php

namespace Tests\Unit\ModularComponents;

use App\ModularComponents\EventsComponent;
use App\ModularComponents\NewsAndEventsComponent;
use App\ModularComponents\NewsComponent;
use Contracts\Repositories\ArticleRepositoryContract;
use Contracts\Repositories\EventRepositoryContract;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class NewsAndEventsComponentTest extends TestCase
{
    #[Test]
    public function news_and_events_component_combines_news_and_events_and_clears_outer_heading(): void
    {
        $eventRepo = Mockery::mock(EventRepositoryContract::class);
        $eventRepo->shouldReceive('getEvents')
            ->with(10, 4, null, null, null)
            ->once()
            ->andReturn(['events' => [['title' => 'Event 1']]]);

        $articleRepo = Mockery::mock(ArticleRepositoryContract::class);
        $articleRepo->shouldReceive('listing')
            ->with(20, 4, 1, [])
            ->once()
            ->andReturn([
                'articles' => [
                    'data' => [['title' => 'News 1']],
                    'meta' => ['total' => 1],
                ],
            ]);

        $component = new NewsAndEventsComponent(
            new NewsComponent($articleRepo),
            new EventsComponent($eventRepo)
        );

        $result = $component->resolve('news-and-events-row-1', [
            'filename' => 'news-and-events-row',
            'events_id' => 10,
            'news_id' => 20,
            'heading' => 'Should be cleared',
        ], [
            'site' => [
                'id' => 1,
                'events' => ['path' => 'main/'],
                'news' => ['application_id' => 2],
            ],
        ]);

        $this->assertEquals([['title' => 'Event 1']], $result['data']['events']);
        $this->assertEquals([['title' => 'News 1']], $result['data']['news']);
        $this->assertEquals(['total' => 1], $result['meta']);
        $this->assertEquals('', $result['component']['heading']);
        $this->assertEquals('main/', $result['component']['cal_name']);
        $this->assertEquals(config('base.news_listing_route'), $result['component']['news_route']);
    }
}
