<?php

namespace App\View\Components;

class ButtonColumn extends BaseComponent
{
    public string $allClasses;

    public function __construct(array $data = [], array $component = [])
    {
        parent::__construct($data, $component);

        $this->allClasses = ButtonRow::buttonClasses($data, $component);
    }
}
