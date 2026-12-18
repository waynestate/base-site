<?php

namespace App\View\Components;

use Illuminate\Support\Str;

/**
 * Button row
 *
 * A row of buttons, one per promo item, shown only when the item has a link.
 *
 * @group Buttons
 * @item title                   Button text
 * @item link                    Where the button goes; no link, no button
 * @item excerpt                 Optional second line of text
 * @item option                  Button style: Default, Green, Green gradient, Gold, Gold gradient or Image. Image is per button; the other styles come from the last item that names one and apply to every button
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
 * @setting columns          Buttons per row on wide screens, 1 to 4 (default 3); 1 keeps buttons their natural width
 * @setting buttonSize       large for bigger buttons
 */
class ButtonRow extends BaseComponent
{
    /**
     * Button option keywords and the button class each one adds.
     */
    private const BUTTON_CLASSES = [
        'green' => '--green',
        'green-gradient' => '--green-gradient',
        'gold' => '--gold',
        'gold-gradient' => '--gold-gradient',
        'image' => '--image',
    ];

    public string $colCountMd;

    public string $colCountXl;

    public string $allClasses;

    public function __construct(array $data = [], array $component = [])
    {
        parent::__construct($data, $component);

        $this->colCountMd = ! empty($component['columns']) && count($data) > 1 ? (count($data) % 2 == 0 ? '2' : '3') : '';
        $this->colCountXl = ! empty($component['columns']) ? $component['columns'] : '3';

        $this->allClasses = self::buttonClasses($data, $component);
    }

    /**
     * The classes every button gets: its style from the last button option that names one (the component's option overrides each button's), its size and its width.
     */
    public static function buttonClasses(array $data, array $component): string
    {
        $buttonClass = '';
        foreach ($data as $button) {
            foreach (self::BUTTON_CLASSES as $type => $class) {
                $option = $component['option'] ?? $button['option'] ?? '';

                if (preg_match('/\b' . preg_quote(Str::slug($type), '/') . '\b/i', Str::slug($option))) {
                    $buttonClass = 'button' . $class;
                }
            }
        }

        $sizeClass = ! empty($component['buttonSize']) ? 'button--' . $component['buttonSize'] : '';
        $widthClass = ! empty($component['columns']) && $component['columns'] === 1 ? '' : 'w-full';

        return implode(' ', array_filter([$buttonClass, $sizeClass, $widthClass]));
    }
}
