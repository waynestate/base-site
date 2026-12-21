<?php

namespace App\View\Components;

use Illuminate\Support\Str;

/**
 * News feature grid
 *
 * Recent news as one large lead story with two smaller stories beside it, and optionally a list of more headlines. Use it to feature news at the top of a page.
 *
 * Articles come from the news application, not a promo group. The first article is the lead and the next two are the smaller stories. With list_position set, the rest are listed as links; with three or fewer articles there's no list and the grid uses the full width.
 *
 * @group News & events
 * @item title     Article headline
 * @item link      Link to the article
 * @item featured  Article image (url and alt_text); without one, the site's share image
 * @setting news_id        News application ID to list articles from (default the site's own)
 * @setting limit          Number of articles: three for the grid plus the rest for the list (8 gives five list links)
 * @setting topics         Only articles with these topic IDs
 * @setting featured       true lists only featured articles
 * @setting list_position  Where the list of more headlines goes on wide screens: off (default, no list), left or right; on mobile it follows the grid
 * @setting news_route     Path of the "More news" link, after the site folder (default the base news listing)
 * @setting link_text      Text of that link (default More news)
 * @setting show_more      false hides the More news link, which is under the list when there is one, otherwise under the grid
 */
class NewsFeatureGrid extends BaseComponent
{
    public ?array $featured;

    public array $secondaryItems;

    public array $listItems;

    public string $listPosition;

    public bool $showList;

    /**
     * Prefix for this grid's aria ids, unique so several grids can share a page.
     */
    public string $instanceId;

    public function __construct(array $data = [], array $component = [], public array $base = [])
    {
        parent::__construct($data, $component);

        $items = array_values($data);

        $this->featured = $items[0] ?? null;
        $this->secondaryItems = array_slice($items, 1, 2);
        $this->listPosition = $component['list_position'] ?? 'off';
        $this->listItems = in_array($this->listPosition, ['left', 'right'], true) ? array_slice($items, 3) : [];
        $this->showList = $this->listItems !== [];
        $this->instanceId = 'news-grid-' . Str::uuid();
    }

    /**
     * The article's image, or the site's share image when it has none.
     */
    public function image(array $item): ?string
    {
        return ! empty($item['featured']['url']) ? $item['featured']['url'] : config('base.meta_image');
    }

    /**
     * Alt text to go with image(): the article's own only when its own image is used.
     */
    public function alt(array $item): ?string
    {
        return ! empty($item['featured']['url']) ? ($item['featured']['alt_text'] ?? config('base.meta_image_alt')) : config('base.meta_image_alt');
    }
}
