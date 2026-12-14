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
     * Arrays a component reads that aren't its items.
     */
    private const NOT_ITEMS = ['base', 'component', 'data', 'hero', 'this'];

    /**
     * Item fields nobody enters: IDs read only to build an anchor, and the fields HeroRepository adds.
     */
    private const SKIPPED_FIELDS = ['event_id', 'hero_classes', 'hero_type', 'id', 'promo_item_id'];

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

        [$items, $settings] = $this->reads($name);

        foreach (array_diff($items, array_keys($metadata['items'])) as $key) {
            $problems[] = "Reads item field '{$key}' with no @item line";
        }

        foreach (array_diff(array_keys($metadata['items']), $items) as $key) {
            $problems[] = "@item {$key} isn't read by the class or its views";
        }

        foreach (array_diff($settings, array_keys($metadata['settings']), array_keys(ComponentMetadata::shared())) as $key) {
            $problems[] = "Reads setting '{$key}' with no @setting line";
        }

        foreach (array_diff(array_keys($metadata['settings']), $settings, $this->repositorySettings()) as $key) {
            $problems[] = "@setting {$key} isn't read by the class or its views";
        }

        return $problems;
    }

    /**
     * The item fields and settings a component reads, from its class, its view and the partials that view includes.
     */
    private function reads(string $name): array
    {
        $source = preg_replace(['#/\*.*?\*/#s', '#^\s*//[^\n]*#m'], '', file_get_contents(app_path('View/Components/' . Str::studly($name) . '.php')))
            . $this->view('components/' . $name);

        preg_match_all('/\$component\[[\'"](\w+)[\'"]\]/', $source, $settings);
        preg_match_all('/(?:\$|->)(\w+)\[[\'"](\w+)[\'"]\]/', $source, $reads, PREG_SET_ORDER);

        $items = array_map(fn (array $read) => $read[2], array_filter($reads, fn (array $read) => ! in_array($read[1], self::NOT_ITEMS, true) && ! in_array($read[2], self::SKIPPED_FIELDS, true)));

        return [array_values(array_unique($items)), array_values(array_unique($settings[1]))];
    }

    /**
     * Settings ModularPageRepository reads while it fetches a component's data (limit, topics, ...)
     */
    private function repositorySettings(): array
    {
        preg_match_all('/(?:\$component|\[\$name\])\[[\'"](\w+)[\'"]\]/', file_get_contents(app_path('Repositories/ModularPageRepository.php')), $settings);

        return array_values(array_unique($settings[1]));
    }

    /**
     * A view's source followed by the source of every view it includes, once each.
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

        foreach ($includes[1] as $include) {
            $source .= $this->view($include, $seen);
        }

        return $source;
    }
}
