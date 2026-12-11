<?php

namespace Tests\Unit\ModularComponents;

use App\ModularComponents\StaticComponent;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class StaticComponentTest extends TestCase
{
    #[Test]
    public function static_component_wraps_component_config_as_data_and_unsets_outer_heading(): void
    {
        $component = new StaticComponent();

        $result = $component->resolve('heading-1', [
            'filename' => 'heading',
            'heading' => 'Section Title',
            'headingLevel' => 'h2',
        ], []);

        $this->assertEquals('Section Title', $result['data'][0]['heading']);
        $this->assertArrayNotHasKey('heading', $result['component']);
        $this->assertEquals('heading', $result['component']['filename']);
    }
}
