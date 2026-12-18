<?php

namespace Tests\Unit\ModularComponents;

use App\ModularComponents\EventsComponent;
use Contracts\Repositories\EventRepositoryContract;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class EventsComponentTest extends TestCase
{
    #[Test]
    public function events_column_uses_compact_listing_and_defaults(): void
    {
        $eventRepo = Mockery::mock(EventRepositoryContract::class);
        $eventRepo->shouldReceive('getEvents')
            ->with(10, 4, null, null, null)
            ->once()
            ->andReturn(['events' => [['title' => 'Campus Tour']]]);

        $component = new EventsComponent($eventRepo);

        $result = $component->resolve('events-column-1', [
            'filename' => 'events-column',
        ], [
            'site' => [
                'id' => 10,
                'events' => ['path' => 'main/'],
            ],
        ]);

        $this->assertEquals([['title' => 'Campus Tour']], $result['data']);
        $this->assertEquals('Events', $result['component']['heading']);
        $this->assertEquals('main/', $result['component']['cal_name']);
        $this->assertEquals(10, $result['component']['id']);
    }

    #[Test]
    public function events_row_uses_full_listing_with_default_limit_of_three(): void
    {
        $eventRepo = Mockery::mock(EventRepositoryContract::class);
        $eventRepo->shouldReceive('getEventsFullListing')
            ->with(25, 3, 4, 1, 1)
            ->once()
            ->andReturn(['events' => [['title' => 'Lecture']]]);

        $component = new EventsComponent($eventRepo);

        $result = $component->resolve('events-row-1', [
            'filename' => 'events-row',
            'events_id' => 25,
            'heading' => 'Upcoming',
            'cal_name' => 'custom/',
            'audience_id' => 4,
            'is_featured' => 1,
            'featured_images_only' => 1,
        ], [
            'site' => ['id' => 10],
        ]);

        $this->assertEquals([['title' => 'Lecture']], $result['data']);
        $this->assertEquals('Upcoming', $result['component']['heading']);
        $this->assertEquals('custom/', $result['component']['cal_name']);
    }

    #[Test]
    public function events_featured_row_defaults_to_four_columns(): void
    {
        $eventRepo = Mockery::mock(EventRepositoryContract::class);
        $eventRepo->shouldReceive('getEventsFullListing')
            ->with(10, 4, null, null, null)
            ->once()
            ->andReturn(['events' => []]);

        $component = new EventsComponent($eventRepo);

        $result = $component->resolve('events-featured-row-1', [
            'filename' => 'events-featured-row',
            'columns' => null,
        ], [
            'site' => ['id' => 10],
        ]);

        $this->assertEquals(4, $result['component']['columns']);
    }
}
