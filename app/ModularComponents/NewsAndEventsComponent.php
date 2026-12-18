<?php

namespace App\ModularComponents;

class NewsAndEventsComponent implements ModularComponent
{
    public function __construct(
        protected NewsComponent $news,
        protected EventsComponent $events
    ) {
    }

    /**
     * {@inheritdoc}
     */
    public function resolve(string $name, array $component, array $base): array
    {
        $eventsResult = $this->events->resolve($name, $component, $base);
        $newsResult = $this->news->resolve($name, $component, $base);

        $resolvedComponent = array_merge($eventsResult['component'], $newsResult['component']);
        // Headings are rendered inside the news-and-events component Blade view
        $resolvedComponent['heading'] = '';

        return [
            'data' => [
                'events' => $eventsResult['data'],
                'news' => $newsResult['data'],
            ],
            'component' => $resolvedComponent,
            'meta' => $newsResult['meta'] ?? [],
        ];
    }
}
