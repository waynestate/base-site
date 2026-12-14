<?php

namespace App\View\Components;

/**
 * Events row
 *
 * Upcoming events from the events calendar, each with its date beside it, and a link to the full calendar.
 *
 * Events come from events.wayne.edu, not a promo group, so the items are calendar events.
 *
 * @group News & events
 * @item title       Event name
 * @item url         Link to the event
 * @item date        Event date, shown as month and day
 * @item start_time  Start time, unless it's all day
 * @item is_all_day  All-day events show "All day" instead of a time
 * @setting events_id  Calendar ID to list events from (default the site's own calendar)
 * @setting limit      Number of events (default 3)
 * @setting columns    Events per row on wide screens (default 3)
 * @setting cal_name   Calendar path for the "More events" link (default the site's events path)
 * @setting link_text  Text of that link (default More events)
 */
class EventsRow extends BaseComponent
{
    public function __construct(array $data = [], array $component = [], public array $base = [])
    {
        parent::__construct($data, $component);
    }
}
