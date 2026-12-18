<?php

namespace App\View\Components;

/**
 * Page content column
 *
 * The page's main content from the CMS editor, in a half-width column beside other components.
 *
 * @group Page content
 */
class PageContentColumn extends BaseComponent
{
    public function __construct(array $data = [], array $component = [], public array $base = [])
    {
        parent::__construct($data, $component);
    }
}
