<?php

namespace App\View\Components;

/**
 * List row
 *
 * Promo item titles split into two or three bulleted lists side by side, each item linked when it has a link. Use it for a longer list of links across the page.
 *
 * Add list-dark or list-featured to classes for those styles, and list-none to remove the bullets.
 *
 * @group Promo lists
 * @item title  List item text; items without a title are left out
 * @item link   Optional link on that text
 * @setting id               Promo group ID that supplies the items
 * @setting config           Promo group filters, separated by | (e.g. limit:6|randomize)
 * @setting singlePromoView  true links each item that has no link to its own promo page
 * @setting columns          3 splits the items into three lists; anything else into two
 */
class ListRow extends ListColumn
{
    protected function columns(array $component): int
    {
        return ($component['columns'] ?? null) == 3 ? 3 : 2;
    }
}
