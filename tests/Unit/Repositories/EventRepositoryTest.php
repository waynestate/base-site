<?php

namespace Tests\Unit\Repositories;

use PHPUnit\Framework\Attributes\Test;
use App\Repositories\EventRepository;
use Factories\ApiError;
use Factories\Event;
use Factories\EventFullListing;
use Factories\EventFullListingNoImage;
use Tests\TestCase;
use Mockery as Mockery;
use Waynestate\Api\Connector;

final class EventRepositoryTest extends TestCase
{
    #[Test]
    public function getting_events_with_api_error_should_return_empty_array(): void
    {
        // Fake return
        $return = app(ApiError::class)->create(1, true);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('calendar.events.listing', Mockery::type('array'))->once()->andReturn($return);
        $wsuApi->shouldReceive('nextRequestProduction')->once();

        // Get the events
        $events = app(EventRepository::class, ['wsuApi' => $wsuApi])->getEvents($this->faker->randomDigit());

        // Make sure we have a blank events array
        $this->assertEquals($events, ['events' => []]);
    }

    #[Test]
    public function getting_events_grouped_by_date(): void
    {
        // Expected events to be returned
        $expected = app(Event::class)->create(2);

        // Event::create()'s faker dates default to somewhere earlier this month,
        // which the repository's now-mandatory past-date expiry filter would
        // strip out. Force both groups into the future so this test exercises
        // grouping behavior without tripping that filter.
        $future_dates = [now()->addDays(10)->format('Y-m-d'), now()->addDays(20)->format('Y-m-d')];
        $expected = collect(array_values($expected))
            ->mapWithKeys(function ($events, $index) use ($future_dates) {
                $date = $future_dates[$index];

                $events = collect($events)->map(function ($event) use ($date) {
                    $event['date'] = $date;

                    return $event;
                })->all();

                return [$date => $events];
            })->all();

        // Maniuplate events to mimic the API return since they aren't grouped yet
        $return['events'] = collect($expected)->flatten(1)->toArray();

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('calendar.events.listing', Mockery::type('array'))->once()->andReturn($return);
        $wsuApi->shouldReceive('nextRequestProduction')->once();

        // Get the events
        $events = app(EventRepository::class, ['wsuApi' => $wsuApi])->getEvents($this->faker->randomDigit());

        $this->assertEquals($expected, $events['events']);
    }

    #[Test]
    public function getting_events_full_listing(): void
    {
        // Expected events to be returned
        $return['events'] = app(EventFullListing::class)->create(4);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('calendar.events.fulllisting', Mockery::type('array'))->once()->andReturn($return);
        $wsuApi->shouldReceive('nextRequestProduction')->once();

        // Get the events
        $events = app(EventRepository::class, ['wsuApi' => $wsuApi])->getEventsFullListing($this->faker->randomDigit());

        $this->assertEquals($return, $events);
    }

    #[Test]
    public function getting_events_full_listing_missing_image(): void
    {
        // Expected events to be returned
        $noimage['events'] = app(EventFullListingNoImage::class)->create(1);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('calendar.events.fulllisting', Mockery::type('array'))->once()->andReturn($noimage);
        $wsuApi->shouldReceive('nextRequestProduction')->once();


        // Get the events
        $events = app(EventRepository::class, ['wsuApi' => $wsuApi])->getEventsFullListing($this->faker->randomDigit());
        $event = collect($events['events'])->first();

        $this->assertTrue(!empty($event['display_image']['full_url']));
        $this->assertTrue(!empty($event['display_image']['description']));
    }

    #[Test]
    public function getting_events_with_api_error_should_not_be_cached(): void
    {
        config(['cache.ttl' => 60]);

        $return['events'] = [['date' => now()->addDays(10)->format('Y-m-d'), 'title' => $this->faker->sentence()]];

        // Mock the connector to fail once and then succeed
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('calendar.events.listing', Mockery::type('array'))->twice()->andReturn(app(ApiError::class)->create(1, true), $return);
        $wsuApi->shouldReceive('nextRequestProduction')->twice();

        $eventRepository = app(EventRepository::class, ['wsuApi' => $wsuApi]);

        $this->assertEquals(['events' => []], $eventRepository->getEvents(1));

        // The error should not be cached, so the next request goes back to the API
        $this->assertCount(1, $eventRepository->getEvents(1)['events']);
    }

    #[Test]
    public function getting_events_with_api_error_should_fall_back_to_last_good_events(): void
    {
        config(['cache.ttl' => 60]);

        $return['events'] = [['date' => now()->addDays(10)->format('Y-m-d'), 'title' => $this->faker->sentence()]];

        // Mock the connector to succeed once and then fail
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('calendar.events.listing', Mockery::type('array'))->twice()->andReturn($return, app(ApiError::class)->create(1, true));
        $wsuApi->shouldReceive('nextRequestProduction')->twice();

        $eventRepository = app(EventRepository::class, ['wsuApi' => $wsuApi]);

        $events = $eventRepository->getEvents(1);

        // Expire the good copy so the next request triggers a deferred refresh that fails
        $this->travel(61)->seconds();

        $this->assertNotEmpty($events['events']);
        $this->assertEquals($events, $eventRepository->getEvents(1));
        app(\Illuminate\Support\Defer\DeferredCallbackCollection::class)->invoke();
        $this->assertEquals($events, $eventRepository->getEvents(1));

        $this->travelBack();
    }

    #[Test]
    public function getting_events_full_listing_with_api_error_should_fall_back_to_last_good_events(): void
    {
        config(['cache.ttl' => 60]);

        $return['events'] = app(EventFullListing::class)->create(4);

        // Mock the connector to succeed once and then fail
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('calendar.events.fulllisting', Mockery::type('array'))->twice()->andReturn($return, app(ApiError::class)->create(1, true));
        $wsuApi->shouldReceive('nextRequestProduction')->twice();

        $eventRepository = app(EventRepository::class, ['wsuApi' => $wsuApi]);

        $eventRepository->getEventsFullListing(1);

        // Expire the good copy so the next request triggers a deferred refresh that fails
        $this->travel(61)->seconds();

        $this->assertEquals($return, $eventRepository->getEventsFullListing(1));
        app(\Illuminate\Support\Defer\DeferredCallbackCollection::class)->invoke();
        $this->assertEquals($return, $eventRepository->getEventsFullListing(1));

        $this->travelBack();
    }
}
