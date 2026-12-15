<?php

namespace App\View\Components;

/**
 * Hero
 *
 * The large image, or video, at the top of the page, with optional text, overlay and buttons. More than one hero item rotates as a carousel.
 *
 * The hero renders above the page, not in the component loop, so the shared settings don't apply to it. Its type comes from option on the page field or the item: Banner (default), Text overlay, Half (or Split), Logo overlay, SVG overlay, Video or Buttons, plus small, large or slim for height and contained or full for width. Each type hides fields it doesn't use: a banner shows only the image. A hero-buttons page field adds a button row inside the hero.
 *
 * @group Hero
 * @item relative_url            The image, or the video file for a Video hero (1600x580px, or 3200x1160px at low quality)
 * @item filename_alt_text       Alt text for the image; for a Video hero, the poster image's URL
 * @item title                   Text over the hero (Text overlay and Logo overlay); only em is kept
 * @item link                    Makes the title, or the overlay image, a link
 * @item description             Text under the title; its links are removed when the item has a link
 * @item secondary_relative_url  Overlay image: an SVG the same size as the image, or a logo over 600px wide
 * @item secondary_alt_text      Alt text for that overlay
 * @item excerpt                 Video hero only: what the video shows, read by screen readers (default Background video now playing)
 * @item option                  This item's hero type, when the page field doesn't set one
 * @setting id               Promo group ID that supplies the items
 * @setting config           Promo group filters, separated by |; limit:N sets how many heroes show, option:... sets the type
 * @setting singlePromoView  true links each item that has no link to its own promo page
 * @setting showTitle        false hides every item's title
 * @setting showExcerpt      false hides every item's excerpt
 * @setting showDescription  false hides every item's description
 * @setting option           Hero type for every item, overriding each item's option
 * @setting heroType         Hero type when there's no option
 * @setting limit            Most hero items to show; config's limit:N sets it (default 1)
 */
class Hero extends BaseComponent
{
    public function __construct(public array $hero = [], public ?string $class = null, public array $base = [])
    {
        parent::__construct();
    }
}
