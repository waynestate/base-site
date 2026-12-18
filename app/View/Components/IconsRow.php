<?php

namespace App\View\Components;

/**
 * Icons row
 *
 * Promo items in a grid, each with a small icon beside its text.
 *
 * @group Promo lists
 * @item title              Bold title
 * @item link               Optional link for the whole item
 * @item excerpt            Optional smaller text under the title
 * @item description        Optional text under the excerpt; its links are removed when the item has a link
 * @item relative_url       The icon
 * @item filename_alt_text  Alt text for the icon
 * @setting id               Promo group ID that supplies the items
 * @setting config           Promo group filters, separated by | (e.g. limit:3|randomize)
 * @setting singlePromoView  true links each item that has no link to its own promo page
 * @setting showTitle        false hides every item's title
 * @setting showExcerpt      false hides every item's excerpt
 * @setting showDescription  false hides every item's description
 * @setting columns          Items per row on wide screens (default 2)
 */
class IconsRow extends BaseComponent
{
    public function titleId(array $item): string
    {
        return 'promo-' . $item['promo_item_id'];
    }
}
