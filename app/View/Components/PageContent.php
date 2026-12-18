<?php

namespace App\View\Components;

/**
 * Page content
 *
 * The page's main content from the CMS editor, placed among the components.
 *
 * It shows only when the page has no page-content-row or page-content-column.
 *
 * @group Page content
 */
class PageContent extends BaseComponent
{
    public function __construct(array $data = [], array $component = [], public array $base = [])
    {
        parent::__construct($data, $component);
    }
}
