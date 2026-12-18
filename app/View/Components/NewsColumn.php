<?php

namespace App\View\Components;

/**
 * News column
 *
 * Recent news headlines as a list of links, and a link to all news. Use it in a column beside other content.
 *
 * Articles come from the news application, not a promo group. The heading defaults to News.
 *
 * @group News & events
 * @item title  Article headline
 * @item link   Link to the article
 * @setting news_id     News application ID to list articles from (default the site's own)
 * @setting limit       Number of articles (default 4)
 * @setting topics      Only articles with these topic IDs
 * @setting featured    true lists only featured articles
 * @setting news_route  Path of the "More news" link, after the site folder (default the base news listing)
 * @setting link_text   Text of that link (default More news)
 * @setting show_more   false hides the More news link
 */
class NewsColumn extends BaseComponent
{
    public function __construct(array $data = [], array $component = [], public array $base = [])
    {
        parent::__construct($data, $component);
    }
}
