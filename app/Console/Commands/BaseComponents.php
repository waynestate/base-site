<?php

namespace App\Console\Commands;

use App\View\ComponentMetadata;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('base:components {components?* : Only these components, by view name (e.g. accordion button-row)} {--json : Print the metadata as JSON instead of checking it}')]
#[Description('Check each component class docblock against what its class and views read, or print the metadata as JSON')]
class BaseComponents extends Command
{
    /**
     * Arrays a component reads that aren't its items (value is one value of a profile field, in partials/profile-field).
     */
    private const NOT_ITEMS = ['base', 'component', 'data', 'extracted', 'hero', 'promos', 'this', 'value'];

    /**
     * Other code that reads a component's items and settings, by view name.
     */
    private const EXTRA_SOURCES = ['hero' => 'Repositories/HeroRepository.php'];

    public function handle(): int
    {
        $components = ComponentMetadata::all();

        if ($this->argument('components')) {
            $components = array_intersect_key($components, array_flip($this->argument('components')));
        }

        if ($this->option('json')) {
            $this->line(json_encode(['shared' => ComponentMetadata::shared(), 'components' => $components], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_FORCE_OBJECT));

            return self::SUCCESS;
        }

        $failed = 0;

        foreach ($components as $name => $metadata) {
            $problems = $this->problems($name, $metadata);

            if ($problems === []) {
                $this->line("<info>✓</info> {$name}");

                continue;
            }

            $failed++;
            $this->line("<error>✗</error> {$name}");

            foreach ($problems as $problem) {
                $this->line("    {$problem}");
            }
        }

        $this->newLine();
        $this->line(($failed ? "<error>{$failed} of " . count($components) . ' components need a docblock fix</error>' : '<info>Every component docblock matches its code</info>'));

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function problems(string $name, array $metadata): array
    {
        $problems = [];

        if ($metadata['name'] === '') {
            $problems[] = 'No name: the first line of the class docblock';
        }

        if ($metadata['purpose'] === '') {
            $problems[] = 'No purpose: a sentence after the name, saying what the component is for';
        }

        if (! in_array($metadata['group'], ComponentMetadata::GROUPS, true)) {
            $problems[] = ($metadata['group'] === '' ? 'No @group' : "Unknown @group {$metadata['group']}") . ': use one of ' . implode(', ', ComponentMetadata::GROUPS);
        }

        [$items, $settings, $derived] = $this->reads($name);

        foreach (array_diff($items, array_keys($metadata['items']), array_keys(ComponentMetadata::shared()['items']), $derived) as $key) {
            $problems[] = "Reads item field '{$key}' with no @item line";
        }

        foreach (array_diff(array_keys($metadata['items']), $items) as $key) {
            $problems[] = "@item {$key} isn't read by the class or its views";
        }

        foreach (array_diff($settings, array_keys($metadata['settings']), array_keys(ComponentMetadata::shared()['settings']), $derived) as $key) {
            $problems[] = "Reads setting '{$key}' with no @setting line";
        }

        foreach (array_diff(array_keys($metadata['settings']), $settings, $this->repositorySettings()) as $key) {
            $problems[] = "@setting {$key} isn't read by the class or its views";
        }

        return $problems;
    }

    /**
     * The item fields and settings a component reads, from its class, its view and the partials that view includes,
     * and the keys that code or the promo parser sets itself, which nobody enters.
     */
    private function reads(string $name): array
    {
        $source = $this->classSource(Str::studly($name))
            . $this->view('components/' . $name)
            . (isset(self::EXTRA_SOURCES[$name]) ? file_get_contents(app_path(self::EXTRA_SOURCES[$name])) : '');

        preg_match_all('/(?:\$component|\[\'component\'\])\[[\'"](\w+)[\'"]\]/', $source, $settings);
        preg_match_all('/(?:\$|->)(\w+)\[[\'"](\w+)[\'"]\]/', $source, $reads, PREG_SET_ORDER);

        preg_match_all('/\[[\'"](\w+)[\'"]\](?:\[\])?\s*=(?![=>])/', $source . file_get_contents(base_path('vendor/waynestate/parse-promos/src/ParsePromos.php')), $derived);

        $items = array_map(fn (array $read) => $read[2], array_filter($reads, fn (array $read) => ! in_array($read[1], self::NOT_ITEMS, true)));

        return [array_values(array_unique($items)), array_values(array_unique($settings[1])), array_values(array_unique([...$derived[1], ...$this->repositoryDerived()]))];
    }

    /**
     * A component class's code without its comments, followed by the code of the component class it extends and every other one it calls (ButtonRow::buttonClasses()), once each.
     */
    private function classSource(string $class, array &$seen = []): string
    {
        $path = app_path("View/Components/{$class}.php");

        if (isset($seen[$class]) || ! is_file($path)) {
            return '';
        }

        $seen[$class] = true;
        $source = preg_replace(['#/\*.*?\*/#s', '#^\s*//[^\n]*#m'], '', file_get_contents($path));

        preg_match_all('/\bextends\s+([A-Z]\w+)|\b([A-Z]\w+)::/', $source, $calls);

        foreach (array_filter([...$calls[1], ...$calls[2]]) as $call) {
            $source .= $this->classSource($call, $seen);
        }

        return $source;
    }

    /**
     * Settings ModularPageRepository and its resolvers in app/ModularComponents read while they fetch a component's data (limit, topics, ...)
     */
    private function repositorySettings(): array
    {
        preg_match_all('/(?:\$component|\[\$name\])\[[\'"](\w+)[\'"]\](?!(?:\[\])?\s*=(?![=>]))/', $this->repositorySource(), $settings);

        return array_values(array_unique($settings[1]));
    }

    /**
     * Settings ModularPageRepository and its resolvers set for the view and never read, so nobody enters them (contact-tables' anchors and toc_id).
     */
    private function repositoryDerived(): array
    {
        preg_match_all('/\$component\[[\'"](\w+)[\'"]\](?:\[\])?\s*=(?![=>])/', $this->repositorySource(), $set);

        return array_values(array_diff(array_unique($set[1]), $this->repositorySettings()));
    }

    private function repositorySource(): string
    {
        return implode('', array_map('file_get_contents', [app_path('Repositories/ModularPageRepository.php'), ...glob(app_path('ModularComponents/*.php'))]));
    }

    /**
     * A view's source followed by the source of every view it includes or renders with an <x-...> tag, once each.
     */
    private function view(string $name, array &$seen = []): string
    {
        $name = str_replace('.', '/', $name);
        $path = resource_path("views/{$name}.blade.php");

        if (isset($seen[$name]) || ! is_file($path)) {
            return '';
        }

        $seen[$name] = true;
        $source = preg_replace('/\{\{--.*?--\}\}/s', '', file_get_contents($path));

        preg_match_all('/@include(?:If|When|Unless|First)?\(\s*[\'"]([^\'"]+)[\'"]/', $source, $includes);

        preg_match_all('/<x-([\w.-]+)/', $source, $tags);

        foreach ([...$includes[1], ...array_map(fn (string $tag) => 'components/' . $tag, $tags[1])] as $include) {
            $source .= $this->view($include, $seen);
        }

        return $source;
    }
}
