<?php

namespace App\View\Components;

/**
 * Spotlight row
 *
 * A quote with the person's name and a round photo, one per promo item, with a line between them. Use it for testimonials across the page.
 *
 * @group Promo features
 * @item title              Name cited under the quote
 * @item link               Optional link for the whole spotlight
 * @item excerpt            The quote; with showDescription, a line under the name instead (like a degree or job title). Only em, strong and br are kept
 * @item description        The quote when showDescription is true
 * @item relative_url       Photo, cropped to a circle; square images fit best
 * @item filename_alt_text  Alt text for the photo
 * @setting id               Promo group ID that supplies the items
 * @setting config           Promo group filters, separated by | (e.g. limit:3|randomize)
 * @setting singlePromoView  true links each item that has no link to its own promo page
 * @setting showTitle        false hides every item's title
 * @setting showExcerpt      false hides every item's excerpt
 * @setting showDescription  true uses the description as the quote and moves the excerpt under the name
 */
class SpotlightRow extends BaseComponent
{
    public function titleId(array $item): string
    {
        return 'promo-' . $item['promo_item_id'];
    }
}
