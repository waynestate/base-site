<?php

namespace Tests\Unit\ModularComponents;

use App\ModularComponents\ComponentStyles;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ComponentStylesTest extends TestCase
{
    #[Test]
    public function apply_classes_assigns_container_background_and_component_classes(): void
    {
        $styles = new ComponentStyles();

        $result = $styles->applyClasses([
            'catalog-1' => [
                'data' => [],
                'component' => [
                    'filename' => 'catalog',
                    'columnSpan' => 8,
                    'classes' => 'bg-green mt-4 custom-inner',
                ],
            ],
            'events-column-1' => [
                'data' => [],
                'component' => [
                    'filename' => 'events-column',
                    'backgroundImageUrl' => 'https://wayne.edu/bg.jpg',
                ],
            ],
            'heading-1' => [
                'data' => [],
                'component' => [
                    'filename' => 'heading',
                ],
            ],
        ]);

        $this->assertEquals('catalog px-4 mt:colspan-8 mt-4 mb-gutter', $result['catalog-1']['component']['containerClass']);
        $this->assertEquals('bg-green', $result['catalog-1']['component']['backgroundClass']);
        $this->assertEquals('custom-inner', $result['catalog-1']['component']['componentClass']);

        $this->assertEquals('events-column px-4 mt:colspan-6 mb-gutter', $result['events-column-1']['component']['containerClass']);
        $this->assertEquals('bg-cover bg-top', $result['events-column-1']['component']['backgroundClass']);

        // Heading components omit mb-gutter
        $this->assertEquals('heading px-container', $result['heading-1']['component']['containerClass']);
    }

    #[Test]
    public function apply_styles_formats_background_image_url_inline_style(): void
    {
        $styles = new ComponentStyles();

        $result = $styles->applyStyles([
            'catalog-1' => [
                'data' => [],
                'component' => [
                    'filename' => 'catalog',
                    'backgroundImageUrl' => 'https://wayne.edu/bg.jpg',
                ],
            ],
        ]);

        $this->assertEquals(
            "style=\"background-image:url('https://wayne.edu/bg.jpg');\"",
            $result['catalog-1']['component']['backgroundImageUrl']
        );
    }
}
