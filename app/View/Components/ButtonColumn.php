<?php

namespace App\View\Components;

/**
 * Button column
 *
 * A stack of full-width buttons, one per promo item, shown only when the item has a link. Use it in a narrow column beside other content.
 *
 * @group Buttons
 * @item title                   Button text
 * @item link                    Where the button goes; no link, no button
 * @item excerpt                 Optional second line of text
 * @item option                  Button style: Default, Green, Green gradient or Image
 * @item relative_url            Icon beside the text, or the whole button when the style is Image
 * @item filename_alt_text       Alt text for that image (an Image button falls back to the title)
 * @item secondary_relative_url  Image button only: SVG drawn over the image, the same size
 * @item secondary_alt_text      Alt text for that overlay
 * @setting id               Promo group ID that supplies the items
 * @setting config           Promo group filters, separated by | (e.g. limit:3|randomize)
 * @setting singlePromoView  true links each item that has no link to its own promo page
 * @setting showTitle        false hides every item's title
 * @setting showExcerpt      false hides every item's excerpt
 * @setting option           Button style for every button, overriding each item's option
 * @setting buttonSize       large for bigger buttons
 */
class ButtonColumn extends BaseComponent
{
    public string $allClasses;

    public function __construct(array $data = [], array $component = [])
    {
        parent::__construct($data, $component);

        $this->allClasses = ButtonRow::buttonClasses($data, $component);
    }
}
