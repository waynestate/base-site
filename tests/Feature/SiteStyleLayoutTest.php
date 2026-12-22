<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Vite;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class SiteStyleLayoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Resolves to tests/Fixtures/vite/manifest.json, which has a "nursing" site entry
        Vite::useBuildDirectory('../tests/Fixtures/vite');
    }

    #[Test]
    public function layout_renders_additive_site_css_and_site_js_when_provided(): void
    {
        $view = $this->view('childpage', [
            'base' => [
                'site_css' => 'resources/scss/nursing/main.scss',
                'site_js' => 'resources/js/nursing/main.js',
                'page' => [
                    'controller' => 'ChildpageController',
                    'title' => 'Test Page',
                    'content' => ['main' => '<p>Hello</p>'],
                ],
                'layout' => 'main',
                'show_header' => false,
                'show_site_menu' => false,
            ],
        ]);

        $html = (string) $view;

        $mainCssPos = strpos($html, 'assets/main-AAAA.css');
        $siteCssPos = strpos($html, 'assets/main-CCCC.css');
        $mainJsPos = strpos($html, 'assets/main-BBBB.js');
        $siteJsPos = strpos($html, 'assets/main-DDDD.js');

        $this->assertNotFalse($mainCssPos);
        $this->assertNotFalse($siteCssPos);
        $this->assertNotFalse($mainJsPos);
        $this->assertNotFalse($siteJsPos);

        // Site assets must load after the base assets so they can override them
        $this->assertGreaterThan($mainCssPos, $siteCssPos);
        $this->assertGreaterThan($mainJsPos, $siteJsPos);
    }

    #[Test]
    public function layout_does_not_render_site_css_or_site_js_when_empty(): void
    {
        $view = $this->view('childpage', [
            'base' => [
                'page' => [
                    'controller' => 'ChildpageController',
                    'title' => 'Test Page',
                    'content' => ['main' => '<p>Hello</p>'],
                ],
                'layout' => 'main',
                'show_header' => false,
                'show_site_menu' => false,
            ],
        ]);

        $html = (string) $view;

        $this->assertStringContainsString('assets/main-AAAA.css', $html);
        $this->assertStringContainsString('assets/main-BBBB.js', $html);
        $this->assertStringNotContainsString('assets/main-CCCC.css', $html);
        $this->assertStringNotContainsString('assets/main-DDDD.js', $html);
    }

    #[Test]
    public function vite_assets_use_root_relative_urls(): void
    {
        $this->assertSame('/../tests/Fixtures/vite/assets/main-AAAA.css', Vite::asset('resources/scss/main.scss'));
    }
}
