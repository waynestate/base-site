<?php

namespace App\View\Components;

/**
 * News and events row
 *
 * Recent news and upcoming events side by side, each under its own News or Events heading, with links to all news and the full calendar.
 *
 * It shows the news column and the events column together, and one page field sets both: limit is the number of each, and link_text replaces both links' text. The heading setting is ignored; headingLevel and headingClass style the News and Events headings.
 *
 * @group News & events
 * @item title       Article headline, or event name
 * @item link        Link to the article
 * @item url         Link to the event
 * @item date        Event date; events on the same day share one date
 * @item start_time  Event start time, unless it's all day
 * @item is_all_day  All-day events show "All day" instead of a time
 * @setting news_id     News application ID (default the site's own)
 * @setting events_id   Calendar ID (default the site's own calendar)
 * @setting limit       Number of articles, and of events (default 4)
 * @setting topics      Only articles with these topic IDs
 * @setting news_route  Path of the "More news" link, after the site folder (default the base news listing)
 * @setting cal_name    Calendar path for the "More events" link (default the site's events path)
 * @setting link_text   Text of both links (default More news and More events)
 * @setting show_more   false hides the More news link
 */
class NewsAndEventsRow extends BaseComponent
{
    public function __construct(array $data = [], array $component = [], public array $base = [])
    {
        parent::__construct($data, $component);
    }
}
