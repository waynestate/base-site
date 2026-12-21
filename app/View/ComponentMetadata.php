<?php

namespace App\View;

use App\View\Components\BaseComponent;
use Illuminate\Support\Str;
use ReflectionClass;

/**
 * Reads the docblock on each component class: the text a generated styleguide shows, and later the CMS manifest.
 *
 * Docblock format, on the class:
 *     Name (first line)
 *
 *     Purpose: one or two sentences.
 *
 *     Notes: optional, any further paragraphs.
 *
 *     @group <one of GROUPS>
 *     @item <key> <what it does here>
 *     @setting <key> <what it does here, allowed values and default>
 */
final class ComponentMetadata
{
    public const GROUPS = [
        'Hero',
        'Promo lists',
        'Promo features',
        'News & events',
        'Buttons',
        'Profiles',
        'Page content',
        'Forms',
    ];

    /**
     * Every component, keyed by its view name (the same name the CMS puts in a page field's "filename").
     */
    public static function all(): array
    {
        $components = [];

        foreach (glob(app_path('View/Components/*.php')) as $file) {
            $class = 'App\\View\\Components\\' . basename($file, '.php');

            if (! (new ReflectionClass($class))->isAbstract()) {
                $components[Str::kebab(class_basename($class))] = self::for($class);
            }
        }

        ksort($components);

        return $components;
    }

    /**
     * Settings every component takes, applied by component-loop around it: documented on BaseComponent.
     */
    public static function shared(): array
    {
        return array_intersect_key(self::for(BaseComponent::class), array_flip(['items', 'settings']));
    }

    public static function for(string $class): array
    {
        $metadata = ['name' => '', 'group' => '', 'purpose' => '', 'notes' => '', 'items' => [], 'settings' => []];
        $paragraphs = [''];

        foreach (explode("\n", (new ReflectionClass($class))->getDocComment() ?: '') as $line) {
            $line = trim(preg_replace(['#^\s*(/\*\*|\*/|\*)#', '#\*/\s*$#'], '', $line));

            if (preg_match('/^@(group|item|setting)\s+(\S+)\s*(.*)$/', $line, $tag)) {
                match ($tag[1]) {
                    'group' => $metadata['group'] = trim($tag[2] . ' ' . $tag[3]),
                    'item' => $metadata['items'][$tag[2]] = $tag[3],
                    'setting' => $metadata['settings'][$tag[2]] = $tag[3],
                };
            } elseif ($line === '') {
                $paragraphs[] = '';
            } elseif (! str_starts_with($line, '@')) {
                $paragraphs[array_key_last($paragraphs)] .= ' ' . $line;
            }
        }

        $paragraphs = array_values(array_filter(array_map('trim', $paragraphs)));

        $metadata['name'] = $paragraphs[0] ?? '';
        $metadata['purpose'] = $paragraphs[1] ?? '';
        $metadata['notes'] = implode("\n\n", array_slice($paragraphs, 2));

        return $metadata;
    }
}
