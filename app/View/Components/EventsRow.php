<?php

namespace App\View\Components;

/**
 * Events row
 *
 * Upcoming events from the events calendar, each with its date beside it, and a link to the full calendar.
 *
 * Events come from events.wayne.edu, not a promo group. The heading defaults to Events.
 *
 * @group News & events
 * @item title       Event name
 * @item url         Link to the event
 * @item date        Event date, shown as month and day
 * @item start_time  Start time, unless it's all day
 * @item is_all_day  All-day events show "All day" instead of a time
 * @setting columns               Events per row on wide screens (default 3)
 * @setting events_id             Calendar ID to list events from (default the site's own calendar)
 * @setting limit                 Number of events (default 3)
 * @setting audience_id           Only events for this audience
 * @setting is_featured           Only featured events
 * @setting featured_images_only  Only events with an image
 * @setting cal_name              Calendar path for the "More events" link (default the site's events path)
 * @setting link_text             Text of that link (default More events)
 */
class EventsRow extends BaseComponent
{
    public function __construct(array $data = [], array $component = [], public array $base = [])
    {
        parent::__construct($data, $component);
    }
}
