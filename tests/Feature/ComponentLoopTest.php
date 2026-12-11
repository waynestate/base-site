<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * component-loop renders base's components, which:
 * - declare @props for our x-{components}
 * - maps a base site's include components that haven't been converted yet
 * - *the component loop finds a component in a folder the same way an <x-...> tag does.
 */
final class ComponentLoopTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        View::addLocation(base_path('tests/fixtures/views'));
    }

    #[Test]
    public function component_loop_renders_old_format_and_props_components(): void
    {
        $rendered = $this->renderLoop([
            'modular-old-format-fixture-1' => ['data' => [['title' => 'One']], 'component' => ['filename' => 'old-format-fixture']],
            'modular-props-fixture-1' => ['data' => [['title' => 'One'], ['title' => 'Two']], 'component' => ['filename' => 'props-fixture']],
        ]);

        $this->assertStringContainsString('<p class="old-format">old-format-fixture: 1 items, site 7</p>', $rendered);
        $this->assertStringContainsString('<p class="props">props-fixture: 2 items</p>', $rendered);
    }

    #[Test]
    public function component_loop_skips_a_component_with_no_view(): void
    {
        $rendered = $this->renderLoop([
            'modular-missing-1' => ['data' => [['title' => 'One']], 'component' => ['filename' => 'no-such-component']],
            'modular-props-fixture-1' => ['data' => [['title' => 'One']], 'component' => ['filename' => 'props-fixture']],
        ]);

        $this->assertStringNotContainsString('modular-missing-1', $rendered);
        $this->assertStringContainsString('<p class="props">props-fixture: 1 items</p>', $rendered);
    }

    #[Test]
    public function component_loop_finds_a_component_kept_in_a_folder(): void
    {
        $rendered = $this->renderLoop([
            'modular-folder-fixture-1' => ['data' => [['title' => 'One']], 'component' => ['filename' => 'folder-fixture']],
            'modular-index-fixture-1' => ['data' => [['title' => 'One']], 'component' => ['filename' => 'index-fixture']],
        ]);

        $this->assertStringContainsString('<p class="folder">folder-fixture: 1 items</p>', $rendered);
        $this->assertStringContainsString('<p class="index">index-fixture: 1 items, site 7</p>', $rendered);
    }

    #[Test]
    public function component_view_finds_views_in_the_same_order_as_a_tag(): void
    {
        $this->assertSame('components/props-fixture', component_view('props-fixture'));
        $this->assertSame('components/index-fixture/index', component_view('index-fixture'));
        $this->assertSame('components/folder-fixture/folder-fixture', component_view('folder-fixture'));
        $this->assertNull(component_view('no-such-component'));

        $tag = Blade::render('<x-folder-fixture :data="$data" :component="$component" />', [
            'data' => [['title' => 'One']],
            'component' => ['filename' => 'folder-fixture'],
        ]);
        $this->assertStringContainsString('<p class="folder">folder-fixture: 1 items</p>', $tag);
    }

    /**
     * @param  array<string, array{data: array<int, array<string, string>>, component: array<string, string>}>  $components
     */
    private function renderLoop(array $components): string
    {
        return view('partials.component-loop', [
            'base' => [
                'components' => $components,
                'page' => ['controller' => 'ChildpageController'],
                'site' => ['id' => 7],
            ],
        ])->render();
    }
}
