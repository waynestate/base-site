<?php

namespace App\View\Components;

/**
 * Promo row
 *
 * Promo items as a list, each with its image beside the text. Use it for a few items that need more than a title.
 *
 * @group Promo lists
 * @item title              Bold title; without an image it's a heading (headingLevel and headingClass style it)
 * @item link               Where the item goes; a YouTube link shows the video's thumbnail with a play button
 * @item excerpt            Optional smaller text under the title; only em, strong and br are kept
 * @item description        Optional text under the excerpt; its links are removed when the item has a link
 * @item relative_url       Image beside the text
 * @item filename_alt_text  Alt text for that image
 * @setting id               Promo group ID that supplies the items
 * @setting config           Promo group filters, separated by | (e.g. limit:3|randomize)
 * @setting singlePromoView  true links each item that has no link to its own promo page
 * @setting showTitle        false hides every item's title
 * @setting showExcerpt      false hides every item's excerpt
 * @setting showDescription  false hides every item's description
 * @setting imageSize        small for a narrow image (a quarter of the width) beside the text
 * @setting imagePosition    Image side on wide screens: left (default), right or alternate
 * @setting columns          Title size only, for items without an image: below 3 makes titles larger
 */
class PromoRow extends BaseComponent
{
}
