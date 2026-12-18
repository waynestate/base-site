<?php

namespace Tests\fixtures\View\Components;

use App\View\Components\BaseComponent;

/**
 * Prepares a value its view prints, to show the class ran, and takes $base like the events and news components do
 */
class ClassFixture extends BaseComponent
{
    public string $summary;

    public function __construct(array $data = [], array $component = [], public array $base = [])
    {
        parent::__construct($data, $component);

        $this->summary = count($data) . ' items';
    }
}
