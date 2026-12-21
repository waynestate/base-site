<?php

namespace App\View\Components;

/**
 * Gallery
 *
 * Promo items as a grid of images that open full size in a lightbox, with the title as the caption. Use it for a set of photos.
 *
 * Add gallery-hide-titles to classes to hide the titles under the images; they stay as lightbox captions and for screen readers. Add gallery-gold-border for a bottom border on each image that turns gold on hover.
 *
 * @group Promo features
 * @item title              Title under the image, and its caption in the lightbox
 * @item relative_url       The image; items without one are left out
 * @item filename_alt_text  Alt text for that image
 * @setting id          Promo group ID that supplies the items
 * @setting config      Promo group filters, separated by | (e.g. limit:3|randomize)
 * @setting columns     Images per row on wide screens: 2, 3 (default) or 4
 * @setting imageRatio  Crops every image to one shape: square, 4:3, 3:4 or 16:9 (default keeps each image's own shape)
 */
class Gallery extends BaseComponent
{
    /**
     * Grid classes for each columns value; any other value gets three columns.
     */
    private const GRID_CLASSES = [
        2 => 'sm:grid-cols-2',
        4 => 'sm:grid-cols-2 md:grid-cols-4',
    ];

    /**
     * Aspect ratio class for each imageRatio value.
     */
    private const RATIO_CLASSES = [
        'square' => 'aspect-square',
        '4:3' => 'aspect-[4/3]',
        '3:4' => 'aspect-portrait',
        '16:9' => 'aspect-video',
    ];

    public string $gridClass;

    public string $ratioClass;

    public function __construct(array $data = [], array $component = [])
    {
        parent::__construct($data, $component);

        $this->gridClass = self::GRID_CLASSES[$component['columns'] ?? ''] ?? 'sm:grid-cols-2 md:grid-cols-3';
        $this->ratioClass = self::RATIO_CLASSES[$component['imageRatio'] ?? ''] ?? '';
    }

    public function titleId(array $item): string
    {
        return 'promo-' . $item['promo_item_id'];
    }
}
