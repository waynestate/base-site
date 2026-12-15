<?php

namespace App\View\Components;

/**
 * News featured column
 *
 * Recent news with images: the first article large with its headline over the image, the rest smaller beside their headlines. Use it in a column beside other content.
 *
 * Articles come from the news application, not a promo group. The heading defaults to News.
 *
 * @group News & events
 * @item title     Article headline
 * @item link      Link to the article
 * @item featured  Article image (url and alt_text); without one, the WSU share image
 * @setting news_id     News application ID to list articles from (default the site's own)
 * @setting limit       Number of articles (default 4)
 * @setting topics      Only articles with these topic IDs
 * @setting featured    true lists only featured articles
 * @setting news_route  Path of the "More news" link, after the site folder (default the base news listing)
 * @setting link_text   Text of that link (default More news)
 */
class NewsFeaturedColumn extends BaseComponent
{
    public function __construct(array $data = [], array $component = [], public array $base = [])
    {
        parent::__construct($data, $component);
    }

    public function titleId(array $item): string
    {
        return 'news-' . $item['id'];
    }
}
