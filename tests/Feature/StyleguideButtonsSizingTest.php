<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class StyleguideButtonsSizingTest extends TestCase
{
    #[Test]
    public function default_buttons_page_renders_default_and_large_button_rows(): void
    {
        $response = $this->call('GET', '/styleguide/component/buttons');

        $response->assertStatus(200);
        $this->assertStringContainsString('Default button row', $response->getContent());
        $this->assertStringContainsString('Large button row', $response->getContent());
        $this->assertStringContainsString('button--large', $response->getContent());
    }

    #[Test]
    public function default_buttons_page_renders_under_menu_buttons(): void
    {
        $response = $this->call('GET', '/styleguide/component/buttons');

        $response->assertStatus(200);
        $this->assertStringContainsString('class="under-menu"', $response->getContent());
    }

    #[Test]
    public function sizing_buttons_page_renders_large_buttons_and_config(): void
    {
        $response = $this->call('GET', '/styleguide/component/buttons/sizing');

        $response->assertStatus(200);
        $this->assertStringContainsString('button--large', $response->getContent());
        $this->assertStringContainsString('"buttonSize":"large"', $response->getContent());
    }

    #[Test]
    public function default_hero_buttons_page_does_not_render_large_buttons(): void
    {
        $response = $this->call('GET', '/styleguide/component/hero/buttons');

        $response->assertStatus(200);
        $this->assertStringNotContainsString('button--large', $response->getContent());
    }

    #[Test]
    public function large_hero_buttons_page_renders_large_buttons_and_config(): void
    {
        $response = $this->call('GET', '/styleguide/component/hero/buttonslarge');

        $response->assertStatus(200);
        $this->assertStringContainsString('button--large', $response->getContent());
        $this->assertStringContainsString('"buttonSize":"large"', $response->getContent());
    }
}
