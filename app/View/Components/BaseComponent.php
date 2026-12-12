<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\View\Component;

/**
 * Every base component extends this: the class prepares values, its view in components/ renders them.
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
