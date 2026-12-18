<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * component-loop renders base's components, which:
 * - declare @props for our x-{components}
 * - maps a base site's include components that haven't been converted yet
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
    public function component_view_finds_a_component_by_its_filename(): void
    {
        $this->assertSame('components/props-fixture', component_view('props-fixture'));
        $this->assertNull(component_view('no-such-component'));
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
