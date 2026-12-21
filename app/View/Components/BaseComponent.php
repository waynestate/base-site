<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\View\Component;

/**
 * Every base component extends this: the class prepares values, its view in components/ renders them.
 *
 * The item fields and settings below work on every component, so a component's own docblock doesn't repeat them. The CMS sets the IDs on every item, and components use them for anchors and aria ids. component-loop and ModularPageRepository apply the settings around the component. The hero renders outside component-loop, so of the settings only classes and the class keys reach it: background classes go on the hero image, margin classes on the hero section.
 *
 * @item promo_item_id          Set by the CMS on every promo item; anchors and aria ids
 * @item id                     Set by the CMS on every news item; anchors
 * @item event_id               Set by the CMS on every event; anchors
 * @setting filename            Set from the page field's name, not entered: modular-accordion-1 renders accordion
 * @setting heading             Heading above the component
 * @setting headingClass        Classes on that heading (e.g. divider-gold)
 * @setting headingLevel        Heading tag: h2 (default) to h6
 * @setting columnSpan          Width in a 12-column row, 1 to 12 (default 6 for a -column component, otherwise full width)
 * @setting classes             Classes for the section: background (bg-), margins (my-, mt-, mb-) and the rest go on the component
 * @setting sectionClass        Older name for classes, still supported
 * @setting componentClass      Older name for classes, still supported
 * @setting containerClass      Classes for the section itself, kept as entered
 * @setting backgroundClass     Classes for the section's background, kept as entered
 * @setting backgroundImageUrl  Background image behind the section
 * @setting visibility          data-only (default) shows the component only when it has items; hide never shows it; always shows it even when empty
 */
abstract class BaseComponent extends Component
{
    /**
     * $data is protected and passed to the view in render(), because Laravel doesn't pass a public property named data.
     */
    public function __construct(protected array $data = [], public array $component = [])
    {
    }

    protected static function headingBelow(array $component): string
    {
        $parent = ! empty($component['heading']) ? strtolower($component['headingLevel'] ?? 'h2') : null;

        return match ($parent) {
            'h2' => 'h3',
            'h3', 'h4' => 'h4',
            default => 'h2',
        };
    }

    public function render(): View
    {
        return view('components.' . Str::kebab(class_basename($this)), ['data' => $this->data]);
    }
}
