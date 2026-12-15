<?php

namespace App\View\Components;

/**
 * Catalog
 *
 * Promo items as a grid of cards, or a list when columns is 1. Use it for many items of the same kind, like people or programs.
 *
 * Set groupByOptions to true to group the items under a heading for each option, with items that have no option last.
 *
 * @group Promo lists
 * @item title              Bold title; without an image it's a heading (headingLevel and headingClass style it)
 * @item link               Where the item goes; a YouTube link shows the video's thumbnail with a play button
 * @item excerpt            Optional smaller text under the title; only em, strong and br are kept
 * @item description        Optional text under the excerpt; its links are removed when the item has a link
 * @item relative_url       Image above the text (beside it when columns is 1)
 * @item filename_alt_text  Alt text for that image
 * @setting id               Promo group ID that supplies the items
 * @setting config           Promo group filters, separated by | (e.g. limit:3|randomize)
 * @setting singlePromoView  true links each item that has no link to its own promo page
 * @setting showTitle        false hides every item's title
 * @setting showExcerpt      false hides every item's excerpt
 * @setting showDescription  false hides every item's description
 * @setting columns          Cards per row on wide screens (default 3); 1 shows a list with small images
 * @setting gradientOverlay  true puts the text over the bottom of the image on a dark gradient
 * @setting groupByOptions   true groups the items by their option, each group under its own heading
 * @setting imagePosition    Image side when columns is 1: left (default), right or alternate
 */
class Catalog extends BaseComponent
{
}
