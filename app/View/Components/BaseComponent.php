<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\View\Component;

/**
 * Every base component extends this: the class prepares values, its view in components/ renders them.
 *
 * The settings below work on every component. component-loop and ModularPageRepository apply them around the component, so a component's own docblock lists only the settings it reads itself.
 *
 * @setting filename            Which component renders this page field, by view name (e.g. accordion)
 * @setting id                  Promo group ID that supplies the items
 * @setting config              Promo group filters, separated by | (e.g. limit:3|randomize)
 * @setting heading             Heading above the component
 * @setting headingClass        Classes on that heading (e.g. divider-gold)
 * @setting headingLevel        Heading tag: h2 (default) to h6
 * @setting columnSpan          Width in a 12-column row, 1 to 12 (default 12)
 * @setting classes             Classes for the section: background (bg-), margins (my-, mt-, mb-) and the rest go on the component
 * @setting backgroundImageUrl  Background image behind the section
 */
abstract class BaseComponent extends Component
{
    /**
     * $data is protected and passed to the view in render(), because Laravel doesn't pass a public property named data.
     */
    public function __construct(protected array $data = [], public array $component = [])
    {
    }

    public function render(): View
    {
        return view('components.' . Str::kebab(class_basename($this)), ['data' => $this->data]);
    }
}
