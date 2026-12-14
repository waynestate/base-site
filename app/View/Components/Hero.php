<?php

namespace App\View\Components;

class Hero extends BaseComponent
{
    public function __construct(public array $hero = [], public ?string $class = null, public array $base = [])
    {
        parent::__construct();
    }
}
