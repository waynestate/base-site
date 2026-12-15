<?php

namespace App\View\Components;

/**
 * Accordion
 *
 * Headings that each open to show one promo item's content. Use it when people need to scan headings and open only the one they need.
 *
 * @group Promo features
 * @item title              Heading on the closed accordion
 * @item description        Content shown when it opens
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
class Accordion extends BaseComponent
{
}
