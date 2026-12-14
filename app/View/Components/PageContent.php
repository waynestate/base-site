<?php

namespace App\View\Components;

class PageContent extends BaseComponent
{
    public function __construct(array $data = [], array $component = [], public array $base = [])
    {
        parent::__construct($data, $component);
    }
}
