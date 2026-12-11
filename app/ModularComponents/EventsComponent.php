<?php

namespace App\ModularComponents;

use Contracts\Repositories\EventRepositoryContract;
use Illuminate\Support\Str;

class EventsComponent implements ModularComponent
{
    public function __construct(
        protected EventRepositoryContract $event
    ) {
    }

    /**
     * {@inheritdoc}
     */
    public function resolve(string $name, array $component, array $base): array
    {
        $filename = $component['filename'] ?? '';
        $component['id'] = $component['events_id'] ?? $component['id'] ?? $base['site']['id'];

        // Restrict standard events row to 3 items
        $limit = ($filename === 'events-row')
            ? ($component['limit'] ?? 3)
            : ($component['limit'] ?? 4);

        if ($filename === 'events-column' || Str::startsWith($filename, 'news-and-events')) {
            $events = $this->event->getEvents(
                $component['id'],
                $limit,
                audience_id: $component['audience_id'] ?? null,
                is_featured: $component['is_featured'] ?? null,
                featured_images_only: $component['featured_images_only'] ?? null,
            );
        } else {
            $events = $this->event->getEventsFullListing(
                $component['id'],
                $limit,
                audience_id: $component['audience_id'] ?? null,
                is_featured: $component['is_featured'] ?? null,
                featured_images_only: $component['featured_images_only'] ?? null,
            );
        }

        if (!array_key_exists('heading', $component)) {
            $component['heading'] = 'Events';
        }

        if ($filename === 'events-featured-row' && empty($component['columns'])) {
            $component['columns'] = 4;
        }

        if (empty($component['cal_name']) && !empty($base['site']['events']['path'])) {
            $component['cal_name'] = $base['site']['events']['path'];
        }

        return [
            'data' => $events['events'] ?? [],
            'component' => $component,
        ];
    }
}
