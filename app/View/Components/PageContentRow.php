<?php

namespace App\View\Components;

/**
 * Page content row
 *
 * The page's main content from the CMS editor, at full width among the components.
 *
 * @group Page content
 */
class PageContentRow extends BaseComponent
{
    public function __construct(array $data = [], array $component = [], public array $base = [])
    {
        parent::__construct($data, $component);
    }
}
