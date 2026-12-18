<?php

namespace Tests\Feature;

use App\View\ComponentMetadata;
use App\View\Components\Accordion;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Component class docblocks hold the metadata for the generated styleguide, and base:components checks them against the code.
 */
final class ComponentMetadataTest extends TestCase
{
    #[Test]
    public function it_reads_a_component_docblock(): void
    {
        $metadata = ComponentMetadata::for(Accordion::class);

        $this->assertSame('Accordion', $metadata['name']);
        $this->assertSame('Promo features', $metadata['group']);
        $this->assertStringStartsWith('Headings that each open', $metadata['purpose']);
        $this->assertSame('Heading on the closed accordion', $metadata['items']['title']);
        $this->assertSame('Image position: Left, Center or Right (default Right)', $metadata['items']['option']);
        $this->assertSame("Image position for every item, overriding each item's option", $metadata['settings']['option']);
    }

    #[Test]
    public function every_component_is_listed_by_view_name_with_the_shared_settings_apart(): void
    {
        $components = ComponentMetadata::all();

        $this->assertCount(27, $components);
        $this->assertSame('Events row', $components['events-row']['name']);
        $this->assertArrayNotHasKey('base-component', $components);
        $this->assertArrayHasKey('heading', ComponentMetadata::shared()['settings']);
        $this->assertArrayHasKey('promo_item_id', ComponentMetadata::shared()['items']);
    }

    #[Test]
    public function every_component_docblock_matches_its_code(): void
    {
        $this->artisan('base:components')->assertSuccessful();
    }
}
