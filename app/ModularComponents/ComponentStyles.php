<?php

namespace App\ModularComponents;

use Illuminate\Support\Str;

class ComponentStyles
{
    /**
     * Assign container, background, and inner component CSS classes for each modular component.
     */
    public function applyClasses(array $components): array
    {
        foreach ($components as $componentName => $component) {
            $config = $component['component'] ?? [];
            $containerClasses = !empty($config['containerClass']) ? [$config['containerClass']] : [];
            $backgroundClasses = !empty($config['backgroundClass']) ? [$config['backgroundClass']] : [];
            $componentClasses = !empty($config['componentClass']) ? [$config['componentClass']] : [];

            if (!empty($config['filename'])) {
                $containerClasses[] = $config['filename'];

                if ($config['filename'] !== 'hero') {
                    if (!empty($config['columnSpan'])) {
                        $containerClasses[] = 'px-4';
                        $containerClasses[] = 'mt:colspan-'.$config['columnSpan'];
                    } elseif (Str::contains($config['filename'], 'column')) {
                        $containerClasses[] = 'px-4';
                        $containerClasses[] = 'mt:colspan-6';
                    } else {
                        $containerClasses[] = 'px-container';
                    }
                }
            }

            // Group legacy/combined class strings into their target wrapper
            $rawClasses = trim(($config['sectionClass'] ?? '').' '.($config['componentClass'] ?? '').' '.($config['classes'] ?? ''));

            if ($rawClasses !== '') {
                foreach (explode(' ', $rawClasses) as $class) {
                    if (Str::contains($class, 'bg-')) {
                        $backgroundClasses[] = $class;
                    } elseif (Str::contains($class, ['my-', 'mt-', 'mb-', 'end', 'left', 'right', 'order-'])) {
                        $containerClasses[] = $class;
                    } else {
                        $componentClasses[] = $class;
                    }
                }
            }

            // Default background image positioning classes without overwriting custom backgroundClass values
            if (!empty($config['backgroundImageUrl']) && empty($backgroundClasses)) {
                $backgroundClasses = ['bg-cover', 'bg-top'];
            }

            // Add default bottom gutter unless margin-bottom is set or component is heading/hero
            if (!empty($containerClasses)
                && empty(preg_grep('/mb-/', $containerClasses))
                && !Str::contains($componentName, ['heading', 'hero'])
            ) {
                $containerClasses[] = 'mb-gutter';
            }

            $components[$componentName]['component']['containerClass'] = trim(implode(' ', $containerClasses));
            $components[$componentName]['component']['backgroundClass'] = trim(implode(' ', $backgroundClasses));
            $components[$componentName]['component']['componentClass'] = trim(implode(' ', $componentClasses));
        }

        return $components;
    }

    /**
     * Format inline style attributes for each modular component.
     */
    public function applyStyles(array $components): array
    {
        foreach ($components as $componentName => $component) {
            if (!empty($component['component']['backgroundImageUrl'])) {
                $components[$componentName]['component']['backgroundImageUrl'] = "style=\"background-image:url('".$component['component']['backgroundImageUrl']."');\"";
            }
        }

        return $components;
    }
}
