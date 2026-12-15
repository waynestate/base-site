<?php

namespace App\View\Components;

/**
 * Tabs
 *
 * Tabs across the top, one per promo item, each showing that item's content. Use it when people need to switch between a few related panels; on small screens it shows as an accordion.
 *
 * @group Promo features
 * @item title              Tab label
 * @item description        Content in the tab's panel
 * @item relative_url       Optional image beside the content
 * @item filename_alt_text  Alt text for that image
 * @item excerpt            Image caption
 * @item option             Image position: Left, Center or Right (default Right)
 * @setting id               Promo group ID that supplies the items
 * @setting config           Promo group filters, separated by | (e.g. limit:3|randomize)
 * @setting showTitle        false hides every item's title
 * @setting showExcerpt      false hides every item's excerpt
 * @setting showDescription  false hides every item's description
 * @setting option           Image position for every item, overriding each item's option
 */
class Tabs extends BaseComponent
{
}
