<?php

namespace App\View\Components;

/**
 * Promo column
 *
 * Promo items stacked as cards, each with its image above the text. Use it in a column beside other content.
 *
 * @group Promo lists
 * @item title              Bold title; without an image it's a heading (headingLevel and headingClass style it)
 * @item link               Where the item goes; a YouTube link shows the video's thumbnail with a play button
 * @item excerpt            Optional smaller text under the title; only em, strong and br are kept
 * @item description        Optional text under the excerpt; its links are removed when the item has a link
 * @item relative_url       Image above the text
 * @item filename_alt_text  Alt text for that image
 * @setting id               Promo group ID that supplies the items
 * @setting config           Promo group filters, separated by | (e.g. limit:3|randomize)
 * @setting singlePromoView  true links each item that has no link to its own promo page
 * @setting showTitle        false hides every item's title
 * @setting showExcerpt      false hides every item's excerpt
 * @setting showDescription  false hides every item's description
 * @setting gradientOverlay  true puts the text over the bottom of the image on a dark gradient
 * @setting columns          Text size only: 3 or fewer keeps titles larger
 */
class PromoColumn extends BaseComponent
{
}
