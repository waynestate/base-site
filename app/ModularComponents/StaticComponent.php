<?php

namespace App\ModularComponents;

class StaticComponent implements ModularComponent
{
    /**
     * {@inheritdoc}
     */
    public function resolve(string $name, array $component, array $base): array
    {
        $resolvedComponent = $component;
        unset($resolvedComponent['heading']);

        return [
            'data' => [$component],
            'component' => $resolvedComponent,
        ];
    }
}
