<?php

namespace App\ModularComponents;

interface ModularComponent
{
    /**
     * Resolve data and normalized configuration for a modular component.
     */
    public function resolve(string $name, array $component, array $base): array;
}
