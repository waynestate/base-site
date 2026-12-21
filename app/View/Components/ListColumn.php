<?php

namespace App\View\Components;

use Illuminate\Support\Str;

/**
 * List column
 *
 * Promo item titles as a bulleted list, each linked when the item has a link. Use it for a short list of links beside other content.
 *
 * Add list-dark or list-featured to classes for those styles, and list-none to remove the bullets.
 *
 * @group Promo lists
 * @item title  List item text; items without a title are left out
 * @item link   Optional link on that text
 * @setting id               Promo group ID that supplies the items
 * @setting config           Promo group filters, separated by | (e.g. limit:6|randomize)
 * @setting singlePromoView  true links each item that has no link to its own promo page
 */
class ListColumn extends BaseComponent
{
    /**
     * The items split into this many lists, in order.
     *
     * @var array<int, array>
     */
    public array $lists;

    public bool $featured;

    public string $gridClass;

    public function __construct(array $data = [], array $component = [])
    {
        parent::__construct($data, $component);

        $columns = $this->columns($component);

        $this->lists = array_chunk($data, max(1, (int) ceil(count($data) / $columns)));
        $this->featured = Str::contains($component['componentClass'] ?? '', 'list-featured');
        $this->gridClass = [2 => 'grid gap-x-12 md:grid-cols-2', 3 => 'grid gap-x-12 md:grid-cols-3'][$columns] ?? '';
    }

    /**
     * How many lists the items are split into.
     */
    protected function columns(array $component): int
    {
        return 1;
    }
}
