<?php

namespace App\View\Components;

class EventsFeaturedColumn extends BaseComponent
{
    public function __construct(array $data = [], array $component = [], public array $base = [])
    {
        parent::__construct($data, $component);
    }

    public function titleId(array $item): string
    {
        return 'event-' . $item['event_id'];
    }
}
