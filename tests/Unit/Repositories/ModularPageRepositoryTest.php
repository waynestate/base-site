<?php

namespace Tests\Unit\Repositories;

use Factories\Article;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use App\Repositories\ModularPageRepository;
use Contracts\Repositories\ArticleRepositoryContract;
use Contracts\Repositories\EventRepositoryContract;
use Contracts\Repositories\ProfileRepositoryContract;
use Factories\Page;
use Factories\Profile;
use Factories\GenericPromo;
use Factories\PromoWithOptions;
use Tests\TestCase;
use Mockery as Mockery;
use Waynestate\Api\Connector;
use Waynestate\Api\News;
use Factories\EventFullListing;

final class ModularPageRepositoryTest extends TestCase
{
    #[Test]
    public function get_modular_page_components_with_json_array(): void
    {
        $page_id = $this->faker->numberbetween(10, 50);
        $promo_group_id = $this->faker->numberbetween(1, 3);

        // Fake return
        $return['promotions'] = app(GenericPromo::class)->create(5, false, [
            'promo_group_id' => $promo_group_id,
            'page_id' => $page_id,
            'group' => [
                'promo_group_id' => $promo_group_id,
            ],
        ]);

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
                'id' => $page_id,
            ],
            'data' => [
                'modular-accordion-1' => json_encode([
                    'id' => $promo_group_id,
                    'config' => 'randomize|limit:25|page_id|first',
                ]),
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Run the promos through the repository
        $components = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);

        $this->assertCount(count($return['promotions']), $components['accordion-1']['data']);
    }

    #[Test]
    public function get_modular_page_components_with_promo_id_only(): void
    {
        $promo_group_id = $this->faker->numberbetween(1, 3);

        // Fake return
        $return['promotions'] = app(GenericPromo::class)->create(5, false, [
            'promo_group_id' => $promo_group_id,
            'group' => [
                'promo_group_id' => $promo_group_id,
            ],
        ]);

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'modular-accordion-2' => $promo_group_id,
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Run the promos through the repository
        $components = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);

        $this->assertCount(count($return['promotions']), $components['accordion-2']['data']);
    }

    #[Test]
    public function get_modular_page_components_page_heading_and_page_content(): void
    {
        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'modular-page-content' => '{}',
                'modular-heading' => '{"heading": "Test"}',
            ],
        ]);

        // Run the promos through the repository
        $components = app(ModularPageRepository::class)->getModularComponents($data);

        $this->assertArrayHasKey('data', $components['page-content']);
        $this->assertArrayHasKey('heading', $components['heading']['data'][0]);
        $this->assertTrue(empty($components['heading']['component']['heading']));
    }

    #[Test]
    public function get_modular_page_components_with_json_array_should_not_have_singleview_excerpt_and_description(): void
    {
        $page_id = $this->faker->numberbetween(10, 50);
        $promo_group_id = $this->faker->numberbetween(1, 3);

        // Fake return
        $return['promotions'] = app(GenericPromo::class)->create(5, false, [
            'promo_group_id' => $promo_group_id,
            'page_id' => $page_id,
            'group' => [
                'promo_group_id' => $promo_group_id,
            ],
        ]);

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
                'id' => $page_id,
            ],
            'data' => [
                'modular-accordion-3' => json_encode([
                    'id' => $promo_group_id,
                    'config' => 'randomize|limit:21|page_id|first',
                    'columns' => '',
                    'singlePromoView' => false,
                    'showExcerpt' => false,
                    'showDescription' => false,
                    'showTitle' => false,
                ]),
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Run the promos through the repository
        $components = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);
        $component = collect($components['accordion-3']['data'])->first();

        $this->assertFalse($components['accordion-3']['component']['singlePromoView']);
        $this->assertFalse($components['accordion-3']['component']['showExcerpt']);
        $this->assertFalse($components['accordion-3']['component']['showDescription']);
        $this->assertFalse($components['accordion-3']['component']['showTitle']);
        $this->assertNotEquals($component['link'], 'view/'.Str::slug($component['title']).'-'.$component['promo_item_id']);
        $this->assertArrayNotHasKey('excerpt', $component);
        $this->assertArrayNotHasKey('description', $component);
    }

    #[Test]
    public function get_modular_page_components_featured_news(): void
    {
        // Fake return
        $return = app(Article::class)->create(4);

        // Mock the connector and set the return
        $newsApi = Mockery::mock(News::class);
        $newsApi->shouldReceive('request')->andReturn($return);

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'modular-news-row-1' => json_encode([
                    'id' => 1,
                    'featured' => true,
                ]),
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn([]);

        // Run the promos through the repository
        $modularComponents = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);

        $this->assertCount(count($return['data']), $modularComponents['news-row-1']['data']);
    }

    #[Test]
    public function get_modular_page_components_news(): void
    {
        // Fake return
        $return = app(Article::class)->create(4);

        // Mock the connector and set the return
        $newsApi = Mockery::mock(News::class);
        $newsApi->shouldReceive('request')->andReturn($return);

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'modular-news-column-1' => json_encode([
                    'id' => 1
                ]),
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn([]);

        // Run the promos through the repository
        $modularComponents = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);

        $this->assertCount(count($return['data']), $modularComponents['news-column-1']['data']);
    }

    #[Test]
    public function get_modular_page_components_events(): void
    {
        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'modular-events-column-1' => json_encode([
                    'id' => 1,
                    'cal_name' => '',
                ]),
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn([]);

        // Run the promos through the repository
        $modularComponents = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);

        $this->assertArrayHasKey('data', $modularComponents['events-column-1']);
    }

    #[Test]
    public function get_modular_page_events_cal_name(): void
    {
        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'modular-events-column-1' => json_encode([
                    'id' => 1,
                    'cal_name' => 'mycal/',
                ]),
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn([]);

        // Run the promos through the repository
        $modularComponents = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);
        $component = collect($modularComponents)->first();

        $this->assertTrue(!empty($component['component']['cal_name']));
        $this->assertEquals($component['component']['cal_name'], 'mycal/');
    }

    #[Test]
    public function get_modular_page_events_default_cal_path(): void
    {
        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'site' => [
                'events' => [
                    'path' => 'default/'
                ],
            ],
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'modular-events-column-1' => json_encode([
                    'id' => 1,
                ]),
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn([]);

        // Run the promos through the repository
        $modularComponents = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);
        $component = collect($modularComponents)->first();

        $this->assertTrue(!empty($component['component']['cal_name']));
    }

    #[Test]
    public function get_modular_page_events_full_listing(): void
    {
        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'modular-events-featured-row-1' => json_encode([
                    'id' => 1,
                    'columns' => null
                ]),
            ],
        ]);

        //$data['data']['components']['modular-events-featured-column-1']['data'] = app(EventFullListing::class)->create(4);
        $events = app(EventFullListing::class)->create(4);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn([]);

        // Run the promos through the repository
        $component = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);

        // TODO figure out how to get events to return with the component
        $this->assertEquals(4, $component['events-featured-row-1']['component']['columns']);
        $this->assertArrayHasKey('filename', $component['events-featured-row-1']['component']);
    }

    #[Test]
    public function get_all_modular_page_config_options(): void
    {
        $page_id = $this->faker->numberbetween(10, 50);
        $promo_group_id = $this->faker->numberbetween(1, 3);

        // Fake return
        $return['promotions'] = app(GenericPromo::class)->create(5, false, [
            'promo_group_id' => $promo_group_id,
            'page_id' => $page_id,
            'link' => '',
            'group' => [
                'promo_group_id' => $promo_group_id,
            ],
        ]);

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
                'id' => $page_id,
            ],
            'data' => [
                'modular-catalog-1' => json_encode([
                    'id' => $promo_group_id,
                    'config' => 'randomize|limit:22|page_id|first',
                    'columns' => 2,
                    'singlePromoView' => true,
                    'showExcerpt' => true,
                    'showDescription' => true,
                    'option' => 'Component Override Option',
                ]),
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Run the promos through the repository
        $components = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);
        $component = collect($components['catalog-1']['data'])->first();
        $config = $components['catalog-1']['component'];

        $this->assertTrue(Str::contains($config['config'], $page_id));
        $this->assertTrue(!empty($config['columns']));
        $this->assertTrue($config['singlePromoView']);
        $this->assertTrue($config['showExcerpt']);
        $this->assertTrue($config['showDescription']);
        $this->assertEquals($component['link'], 'view/'.Str::slug($component['title']).'-'.$component['promo_item_id']);
        $this->assertArrayHasKey('excerpt', $component);
        $this->assertArrayHasKey('description', $component);
        // Test that component option overrides promo item option
        $this->assertEquals('Component Override Option', $component['option']);
    }

    #[Test]
    public function single_promo_view_does_not_override_existing_link(): void
    {
        $promo_group_id = $this->faker->numberbetween(1, 3);
        $external_link = 'https://wayne.edu';

        // Fake return
        $return['promotions'] = app(GenericPromo::class)->create(1, false, [
            'promo_group_id' => $promo_group_id,
            'link' => $external_link,
            'group' => [
                'promo_group_id' => $promo_group_id,
            ],
        ]);

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'modular-catalog-1' => json_encode([
                    'id' => $promo_group_id,
                    'singlePromoView' => true,
                ]),
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Run the promos through the repository
        $components = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);
        $component = collect($components['catalog-1']['data'])->first();

        $this->assertEquals($external_link, $component['link']);
    }

    #[Test]
    public function get_modular_page_with_no_data_should_return_empty(): void
    {
        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
                'id' => $this->faker->numberbetween(10, 50),
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);

        // Run the promos through the repository
        $components = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);

        $this->assertEmpty($components);
    }

    #[Test]
    public function get_modular_page_test_json_configuration(): void
    {
        $page_id = $this->faker->numberbetween(10, 50);

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
                'id' => $page_id,
            ],
            'data' => [
                'modular-accordion-4' => json_encode([
                    'singlePromoView' => false,
                    'showExcerpt' => false,
                    'showDescription' => false,
                ]),
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn([]);

        // Run the promos through the repository
        $components = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);

        $this->assertEmpty($components['accordion-4']['data']);
    }

    #[Test]
    public function modular_page_returns_legacy_accordion_page_array(): void
    {
        $promo_group_id = $this->faker->numberbetween(1, 3);

        // Fake return
        $return['promotions'] = app(GenericPromo::class)->create(5, false, [
            'promo_group_id' => $promo_group_id,
        ]);

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'accordion_promo_group_id' => $promo_group_id,
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Run the promos through the repository
        $components = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);

        $this->assertCount(count($return['promotions']), $components['accordion-999']['data']);
    }

    #[Test]
    public function modular_page_returns_legacy_promo_listing_array(): void
    {
        $promo_group_id = $this->faker->numberbetween(1, 3);

        // Fake return
        $return['promotions'] = app(GenericPromo::class)->create(5, false, [
            'promo_group_id' => $promo_group_id,
        ]);

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'listing_promo_group_id' => $promo_group_id,
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Run the promos through the repository
        $components = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);

        $this->assertCount(count($return['promotions']), $components['catalog-998']['data']);
    }

    #[Test]
    public function modular_page_returns_legacy_promo_grid_array(): void
    {
        $promo_group_id = $this->faker->numberbetween(1, 3);

        // Fake return
        $return['promotions'] = app(GenericPromo::class)->create(5, false, [
            'promo_group_id' => $promo_group_id,
        ]);

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'grid_promo_group_id' => $promo_group_id,
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Run the promos through the repository
        $components = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);

        $this->assertCount(count($return['promotions']), $components['catalog-999']['data']);
    }

    #[Test]
    public function promo_page_returns_legacy_listing_array_with_individual_view(): void
    {
        $promo_group_id = $this->faker->numberbetween(1, 3);

        // Fake return
        $return['promotions'] = app(GenericPromo::class)->create(1, false, [
            'promo_group_id' => $promo_group_id,
            'link' => '',
        ]);

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'listing_promo_group_id' => $promo_group_id,
                'promotion_view_boolean' => 'true',
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Get the promos
        $components = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);
        $component = collect($components['catalog-998']['data'])->first();

        $this->assertEquals($component['link'], 'view/'.Str::slug($component['title']).'-'.$component['promo_item_id']);
    }


    #[Test]
    public function promo_page_returns_legacy_grid_array_with_individual_view(): void
    {
        $promo_group_id = $this->faker->numberbetween(1, 3);

        // Fake return
        $return['promotions'] = app(GenericPromo::class)->create(5, false, [
            'promo_group_id' => $promo_group_id,
            'link' => '',
        ]);

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'grid_promo_group_id' => $promo_group_id,
                'promotion_view_boolean' => 'true',
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Get the promos
        $components = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);
        $component = collect($components['catalog-999']['data'])->first();

        $this->assertEquals($component['link'], 'view/'.Str::slug($component['title']).'-'.$component['promo_item_id']);
    }


    #[Test]
    public function return_modular_promos_by_option(): void
    {
        $promo_group_id = $this->faker->numberbetween(1, 3);

        // Fake return
        $return['promotions'] = app(PromoWithOptions::class)->create(15, false, [
            'promo_group_id' => $promo_group_id,
        ]);

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'modular-catalog-2' => '{
"id":'. $promo_group_id .',
"config":"randomize|limit:23",
"columns":"",
"singlePromoView":true,
"showExcerpt":true,
"showDescription":true,
"groupByOptions":true
}',
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Group the fake return by option
        $return['promotions'] = collect($return['promotions'])->groupBy('option')->toArray();

        // Run the promos through the repository
        $components = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);

        $this->assertTrue(!empty($components['catalog-2']['data']['']));
        $this->assertCount(count($return['promotions']), $components['catalog-2']['data']);
    }

    #[Test]
    public function promo_page_set_columns(): void
    {
        $promo_group_id = $this->faker->numberbetween(1, 3);

        // Fake return
        $return['promotions'] = app(GenericPromo::class)->create(5, false, [
            'promo_group_id' => $promo_group_id,
        ]);

        // Fake return starts at 1 for some reason
        $return['promotions'] = array_values($return['promotions']);

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'modular-catalog-3' => '{
"id":'. $promo_group_id .',
"config":"randomize|limit:24",
"columns":"2"
}',
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Run the promos through the repository
        $components = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);

        $this->assertTrue(!empty($components['catalog-3']['component']['columns']));
    }

    #[Test]
    public function replace_modular_page_relative_urls_and_local_links_for_promos_from_other_sites(): void
    {
        $page_id = $this->faker->numberbetween(10, 50);
        $promo_group_id = $this->faker->numberbetween(1, 3);
        $current_site_id = 1561;
        $promo_site_id = 2;

        // Fake return
        $return['promotions'] = app(GenericPromo::class)->create(5, false, [
            'relative_url' => '/promo/image.jpg',
            'filename_url' => 'https://base.wayne.edu/promo/image.jpg',
            'secondary_relative_url' => '/promo/image2.jpg',
            'secondary_filename_url' => 'https://base.wayne.edu/promo/image2.jpg',
            'link' => '/apply',
            'promo_group_id' => $promo_group_id,
            'page_id' => $page_id,
            'site' => [
                'site_id' => $promo_site_id,
                'url' => 'https://base.wayne.edu',
            ],
            'group' => [
                'promo_group_id' => $promo_group_id,
            ],
        ]);

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'site' => [
                'id' => $current_site_id,
            ],
            'page' => [
                'controller' => 'ChildpageController',
                'id' => $page_id,
            ],
            'data' => [
                'modular-promo-column-1' => json_encode([
                    'id' => $promo_group_id,
                    'config' => 'randomize|limit:2',
                ]),
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Run the promos through the repository
        $components = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);
        $component = collect($components['promo-column-1']['data'])->first();

        $this->assertTrue($component['relative_url'] === $component['filename_url']);
        $this->assertTrue($component['secondary_relative_url'] === $component['secondary_filename_url']);
        $this->assertEquals('https://base.wayne.edu/apply', $component['link']);
    }

    #[Test]
    public function does_not_replace_modular_page_relative_urls_and_local_links_for_promos_from_the_current_site(): void
    {
        $page_id = $this->faker->numberbetween(10, 50);
        $promo_group_id = $this->faker->numberbetween(1, 3);
        $current_site_id = 1561;

        // Fake return
        $return['promotions'] = app(GenericPromo::class)->create(5, false, [
            'relative_url' => '/promo/image.jpg',
            'filename_url' => 'https://base.wayne.edu/promo/image.jpg',
            'secondary_relative_url' => '/promo/image2.jpg',
            'secondary_filename_url' => 'https://base.wayne.edu/promo/image2.jpg',
            'link' => '/apply',
            'promo_group_id' => $promo_group_id,
            'page_id' => $page_id,
            'site' => [
                'site_id' => $current_site_id,
                'url' => 'https://base.wayne.edu',
            ],
            'group' => [
                'promo_group_id' => $promo_group_id,
            ],
        ]);

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'site' => [
                'id' => $current_site_id,
            ],
            'page' => [
                'controller' => 'ChildpageController',
                'id' => $page_id,
            ],
            'data' => [
                'modular-promo-column-1' => json_encode([
                    'id' => $promo_group_id,
                    'config' => 'randomize|limit:2',
                ]),
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Run the promos through the repository
        $components = app(ModularPageRepository::class, ['wsuApi' => $wsuApi])->getModularComponents($data);
        $component = collect($components['promo-column-1']['data'])->first();

        $this->assertEquals('/promo/image.jpg', $component['relative_url']);
        $this->assertEquals('/promo/image2.jpg', $component['secondary_relative_url']);
        $this->assertEquals('/apply', $component['link']);
    }

    #[Test]
    public function get_modular_page_components_with_visibility_options(): void
    {
        $promo_group_id_summon = 9876;
        $promo_group_id_accordion_always = 5432;
        $promo_group_id_accordion_hide = 1111;
        $promo_group_id_accordion_default = 2222;

        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                // 1. Custom component, no ID, visibility = always -> should display
                'modular-weekly-hours-1' => '{"visibility": "always", "filename": "weekly-hours"}',

                // 2. Promo component, ID, visibility = always, no promotions returned -> should display
                'modular-summon-search-1' => '{"id": ' . $promo_group_id_summon . ', "visibility": "always", "filename": "summon-search"}',

                // 3. Promo component, ID, visibility = always, no promotions returned -> should display
                'modular-accordion-1' => '{"id": ' . $promo_group_id_accordion_always . ', "visibility": "always", "filename": "accordion"}',

                // 4. Promo component, ID, visibility = hide, promotions returned -> should NOT display (empty)
                'modular-accordion-2' => '{"id": ' . $promo_group_id_accordion_hide . ', "visibility": "hide", "filename": "accordion"}',

                // 5. Promo component, ID, visibility = data-only (default), no promotions returned -> should NOT display (empty)
                'modular-accordion-3' => '{"id": ' . $promo_group_id_accordion_default . ', "filename": "accordion"}',

                // 6. News and Events component, ID, visibility = always, returns news/events -> should NOT append component, should have news/events
                'modular-news-and-events-1' => '{"id": 1, "visibility": "always", "filename": "news-and-events"}',

                // 7. News and Events component, ID, visibility = always, returns empty news/events -> should append component
                'modular-news-and-events-2' => '{"id": 2, "visibility": "always", "filename": "news-and-events"}',
            ],
        ]);

        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn([
            'promotions' => [
                [
                    'promo_item_id' => 101,
                    'promo_group_id' => $promo_group_id_accordion_hide,
                    'title' => 'Active Promo',
                ]
            ]
        ]);

        $articleRepo = Mockery::mock(ArticleRepositoryContract::class);
        $articleRepo->shouldReceive('listing')
            ->with(1, Mockery::any(), Mockery::any(), Mockery::any())
            ->andReturn(['articles' => ['data' => [['title' => 'News 1']], 'meta' => []]]);
        $articleRepo->shouldReceive('listing')
            ->with(2, Mockery::any(), Mockery::any(), Mockery::any())
            ->andReturn(['articles' => ['data' => [], 'meta' => []]]);

        $eventRepo = Mockery::mock(EventRepositoryContract::class);
        $eventRepo->shouldReceive('getEvents')
            ->with(1, Mockery::any(), Mockery::any(), Mockery::any(), Mockery::any())
            ->andReturn(['events' => [['title' => 'Event 1']]]);
        $eventRepo->shouldReceive('getEvents')
            ->with(2, Mockery::any(), Mockery::any(), Mockery::any(), Mockery::any())
            ->andReturn(['events' => []]);

        $this->app->instance(ArticleRepositoryContract::class, $articleRepo);
        $this->app->instance(EventRepositoryContract::class, $eventRepo);

        $components = app(ModularPageRepository::class, [
            'wsuApi' => $wsuApi,
        ])->getModularComponents($data);

        // 1. Weekly-hours (visibility: always) should be present and contain the component array in its data list
        $this->assertArrayHasKey('weekly-hours-1', $components);
        $this->assertNotEmpty($components['weekly-hours-1']['data']);

        // 2. Summon-search (visibility: always) should be present and contain the component array in its data list
        $this->assertArrayHasKey('summon-search-1', $components);
        $this->assertNotEmpty($components['summon-search-1']['data']);

        // 3. Accordion-1 (visibility: always) should be present and contain data even with 0 promos
        $this->assertArrayHasKey('accordion-1', $components);
        $this->assertNotEmpty($components['accordion-1']['data']);

        // 4. Accordion-2 (visibility: hide) should be empty even though promos were returned
        $this->assertArrayHasKey('accordion-2', $components);
        $this->assertEmpty($components['accordion-2']['data']);

        // 5. Accordion-3 (visibility: data-only / default) should be empty since no promos were returned
        $this->assertArrayHasKey('accordion-3', $components);
        $this->assertEmpty($components['accordion-3']['data']);

        // 6. News-and-events-1 (visibility: always, with data) should contain news and events and NOT append the component array
        $this->assertArrayHasKey('news-and-events-1', $components);
        $this->assertNotEmpty($components['news-and-events-1']['data']['news']);
        $this->assertNotEmpty($components['news-and-events-1']['data']['events']);
        $this->assertArrayNotHasKey(0, $components['news-and-events-1']['data']);

        // 7. News-and-events-2 (visibility: always, empty data) should append the component array to the data list
        $this->assertArrayHasKey('news-and-events-2', $components);
        $this->assertEmpty($components['news-and-events-2']['data']['news']);
        $this->assertEmpty($components['news-and-events-2']['data']['events']);
        $this->assertArrayHasKey(0, $components['news-and-events-2']['data']);
    }

    #[Test]
    public function fully_qualified_url_does_not_change_absolute_links(): void
    {
        $repository = app(ModularPageRepository::class);

        $this->assertEquals(
            'https://wayne.edu/apply',
            $repository->fullyQualifiedUrl('https://wayne.edu/apply', 'https://base.wayne.edu')
        );
    }

    #[Test]
    public function fully_qualified_url_does_not_change_protocol_relative_links(): void
    {
        $repository = app(ModularPageRepository::class);

        $this->assertEquals(
            '//wayne.edu/apply',
            $repository->fullyQualifiedUrl('//wayne.edu/apply', 'https://base.wayne.edu')
        );
    }

    #[Test]
    public function fully_qualified_url_does_not_change_anchor_links(): void
    {
        $repository = app(ModularPageRepository::class);

        $this->assertEquals(
            '#apply',
            $repository->fullyQualifiedUrl('#apply', 'https://base.wayne.edu')
        );
    }

    #[Test]
    public function fully_qualified_url_does_not_change_local_links_without_base_url(): void
    {
        $repository = app(ModularPageRepository::class);

        $this->assertEquals(
            '/apply',
            $repository->fullyQualifiedUrl('/apply')
        );
    }

    #[Test]
    public function fully_qualified_url_adds_scheme_to_base_urls_without_prefix(): void
    {
        $repository = app(ModularPageRepository::class);

        $this->assertEquals(
            'https://wayne.edu/apply',
            $repository->fullyQualifiedUrl('/apply', 'wayne.edu')
        );
    }

    #[Test]
    public function fully_qualified_url_adds_scheme_to_bare_domain_links(): void
    {
        $repository = app(ModularPageRepository::class);

        $this->assertEquals(
            'https://wayne.edu/summer/',
            $repository->fullyQualifiedUrl('wayne.edu/summer/', 'https://wayne.wayne.localhost')
        );
    }

    #[Test]
    public function fully_qualified_url_does_not_change_mailto_links(): void
    {
        $repository = app(ModularPageRepository::class);

        $this->assertEquals(
            'mailto:mark.garrison@wayne.edu',
            $repository->fullyQualifiedUrl('mailto:mark.garrison@wayne.edu', 'https://base.wayne.edu')
        );
    }

    #[Test]
    public function fully_qualified_url_does_not_change_tel_links(): void
    {
        $repository = app(ModularPageRepository::class);

        $this->assertEquals(
            'tel:1-800-222-1222',
            $repository->fullyQualifiedUrl('tel:1-800-222-1222', 'https://base.wayne.edu')
        );
    }

    #[Test]
    public function fully_qualified_url_does_not_change_a_lone_anchor_symbol(): void
    {
        $repository = app(ModularPageRepository::class);

        $this->assertEquals(
            '#',
            $repository->fullyQualifiedUrl('#', 'https://base.wayne.edu')
        );
    }

    #[Test]
    public function fully_qualified_url_does_not_change_a_lone_protocol_relative_slashes(): void
    {
        $repository = app(ModularPageRepository::class);

        $this->assertEquals(
            '//',
            $repository->fullyQualifiedUrl('//', 'https://base.wayne.edu')
        );
    }

    #[Test]
    public function fully_qualified_url_resolves_a_lone_slash_against_base_url(): void
    {
        $repository = app(ModularPageRepository::class);

        $this->assertEquals(
            'https://base.wayne.edu/',
            $repository->fullyQualifiedUrl('/', 'https://base.wayne.edu')
        );
    }

    #[Test]
    public function fully_qualified_url_adds_scheme_to_bare_domain_links_with_numeric_subdomain(): void
    {
        $repository = app(ModularPageRepository::class);

        $this->assertEquals(
            'https://150.wayne.edu',
            $repository->fullyQualifiedUrl('150.wayne.edu', 'https://base.wayne.edu')
        );
    }

    #[Test]
    public function fully_qualified_url_adds_scheme_to_external_bare_www_domain_links(): void
    {
        $repository = app(ModularPageRepository::class);

        $this->assertEquals(
            'https://www.linkedin.com/in/janakabbani',
            $repository->fullyQualifiedUrl('www.linkedin.com/in/janakabbani', 'https://base.wayne.edu')
        );
    }

    #[Test]
    public function fully_qualified_url_makes_absolute_links_relative_when_the_promo_site_is_the_current_site(): void
    {
        $repository = app(ModularPageRepository::class);

        $this->assertEquals(
            '/apply',
            $repository->fullyQualifiedUrl(config('app.url').'/apply', config('app.url'))
        );
    }

    #[Test]
    public function fully_qualified_url_makes_links_relative_when_the_current_site_host_has_a_www_prefix(): void
    {
        $repository = app(ModularPageRepository::class);

        $this->assertEquals(
            '/apply',
            $repository->fullyQualifiedUrl('www.'.parse_url(config('app.url'), PHP_URL_HOST).'/apply', config('app.url'))
        );
    }

    #[Test]
    public function fully_qualified_url_keeps_query_and_fragment_when_relativizing_a_local_site_link(): void
    {
        $repository = app(ModularPageRepository::class);

        $this->assertEquals(
            '/apply?term=fall#form',
            $repository->fullyQualifiedUrl(config('app.url').'/apply?term=fall#form', config('app.url'))
        );
    }

    #[Test]
    public function fully_qualified_url_leaves_relative_links_unchanged_when_the_promo_site_is_the_current_site(): void
    {
        $repository = app(ModularPageRepository::class);

        $this->assertEquals(
            '/apply',
            $repository->fullyQualifiedUrl('/apply', config('app.url'))
        );
    }

    #[Test]
    public function fully_qualified_url_leaves_external_links_absolute_even_when_the_promo_site_is_the_current_site(): void
    {
        $repository = app(ModularPageRepository::class);

        $this->assertEquals(
            'https://wayne.edu/apply',
            $repository->fullyQualifiedUrl('https://wayne.edu/apply', config('app.url'))
        );
    }

    #[Test]
    public function get_modular_page_components_with_container_class(): void
    {
        // Create a fake data request with custom containerClass
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'modular-page-content' => json_encode([
                    'containerClass' => 'custom-container-class',
                ]),
            ],
        ]);

        // Run through repository
        $components = app(ModularPageRepository::class)->getModularComponents($data);

        $this->assertStringContainsString('custom-container-class', $components['page-content']['component']['containerClass']);
        $this->assertStringStartsNotWith(' ', $components['page-content']['component']['containerClass']);
    }

    #[Test]
    public function get_modular_page_components_with_background_class(): void
    {
        // Create a fake data request with custom backgroundClass
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'modular-page-content' => json_encode([
                    'backgroundClass' => 'custom-background-class',
                ]),
            ],
        ]);

        // Run through repository
        $components = app(ModularPageRepository::class)->getModularComponents($data);

        $this->assertStringContainsString('custom-background-class', $components['page-content']['component']['backgroundClass']);
        $this->assertStringStartsNotWith(' ', $components['page-content']['component']['backgroundClass']);
    }

    #[Test]
    public function get_modular_page_components_with_component_class(): void
    {
        // Create a fake data request with custom componentClass
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'modular-page-content' => json_encode([
                    'componentClass' => 'custom-component-class',
                ]),
            ],
        ]);

        // Run through repository
        $components = app(ModularPageRepository::class)->getModularComponents($data);

        $this->assertStringContainsString('custom-component-class', $components['page-content']['component']['componentClass']);
        $this->assertStringStartsNotWith(' ', $components['page-content']['component']['componentClass']);
    }

    #[Test]
    public function get_modular_page_components_with_all_custom_classes(): void
    {
        // Create a fake data request with containerClass, backgroundClass, and componentClass
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'modular-page-content' => json_encode([
                    'containerClass' => 'custom-container-class',
                    'backgroundClass' => 'custom-background-class',
                    'componentClass' => 'custom-component-class',
                ]),
            ],
        ]);

        // Run through repository
        $components = app(ModularPageRepository::class)->getModularComponents($data);

        $this->assertStringContainsString('custom-container-class', $components['page-content']['component']['containerClass']);
        $this->assertStringContainsString('custom-background-class', $components['page-content']['component']['backgroundClass']);
        $this->assertStringContainsString('custom-component-class', $components['page-content']['component']['componentClass']);
    }

    #[Test]
    public function get_modular_page_components_profile_listing_with_group_id_and_ordering(): void
    {
        $profiles = [
            [
                'link' => '/profile/aa0001',
                'full_name' => 'First Person',
                'data' => ['AccessID' => 'aa0001', 'Title' => 'Dean'],
            ],
            [
                'link' => '/profile/aa0002',
                'full_name' => 'Second Person',
                'data' => ['AccessID' => 'aa0002', 'Title' => 'Director'],
            ],
        ];

        $profileRepo = Mockery::mock(ProfileRepositoryContract::class);
        $profileRepo->shouldReceive('getProfiles')
            ->with(42, '10|20', 'subsite/')
            ->once()
            ->andReturn(['profiles' => $profiles]);
        $profileRepo->shouldReceive('orderProfilesById')
            ->with($profiles, 'aa0002,aa0001')
            ->once()
            ->andReturn([$profiles[1], $profiles[0]]);

        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')
            ->with('cms.promotions.listing', Mockery::on(function ($params) {
                return $params['promo_group_id'] === [];
            }))
            ->once()
            ->andReturn([]);

        $data = app(Page::class)->create(1, true, [
            'site' => [
                'id' => 1,
                'subsite-folder' => 'subsite/',
            ],
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'modular-profile-listing-1' => json_encode([
                    'site_id' => 42,
                    'group_id' => '10|20',
                    'profiles_by_accessid' => 'aa0002,aa0001',
                    'columns' => 3,
                    'listing_fields' => ['Title', 'Email'],
                    'heading' => 'Leadership',
                ]),
            ],
        ]);

        $this->app->instance(ProfileRepositoryContract::class, $profileRepo);

        $components = app(ModularPageRepository::class, [
            'wsuApi' => $wsuApi,
        ])->getModularComponents($data);

        $this->assertArrayHasKey('profile-listing-1', $components);
        $this->assertEquals('profile-listing', $components['profile-listing-1']['component']['filename']);
        $this->assertEquals(3, $components['profile-listing-1']['component']['columns']);
        $this->assertEquals(['Title', 'Email'], $components['profile-listing-1']['component']['listing_fields']);
        $this->assertEquals('aa0002', $components['profile-listing-1']['data'][0]['data']['AccessID']);
        // Global profile config must not be mutated
        $this->assertEquals(4, config('base.profile.columns'));
        $this->assertNull(config('base.profile.site_id'));
        $this->assertNull(config('base.profile.group_id'));
    }

    #[Test]
    public function get_modular_page_components_profile_listing_defaults_without_group_id(): void
    {
        $profiles = app(Profile::class)->create(2);

        $profileRepo = Mockery::mock(ProfileRepositoryContract::class);
        $profileRepo->shouldReceive('getDropdownOfGroups')
            ->with(99, null)
            ->once()
            ->andReturn(['dropdown_groups' => ['' => 'All Profiles', 5 => 'Faculty']]);
        $profileRepo->shouldReceive('getGroupIds')
            ->with(null, null, ['' => 'All Profiles', 5 => 'Faculty'])
            ->once()
            ->andReturn('|5');
        $profileRepo->shouldReceive('getProfiles')
            ->with(99, '|5', '')
            ->once()
            ->andReturn(['profiles' => $profiles]);

        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn([]);

        $data = app(Page::class)->create(1, true, [
            'site' => [
                'id' => 99,
                'subsite-folder' => '',
            ],
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'modular-profile-listing' => json_encode([
                    'columns' => 99, // invalid column count falls back to default
                ]),
            ],
        ]);

        $this->app->instance(ProfileRepositoryContract::class, $profileRepo);

        $components = app(ModularPageRepository::class, [
            'wsuApi' => $wsuApi,
        ])->getModularComponents($data);

        $this->assertCount(2, $components['profile-listing']['data']);
        $this->assertEquals(4, $components['profile-listing']['component']['columns']);
    }

    #[Test]
    public function get_modular_page_components_directory_grouped_and_ordered(): void
    {
        $grouped = [
            'Leadership' => [
                ['full_name' => 'Alpha', 'data' => ['AccessID' => 'aa0001']],
                ['full_name' => 'Beta', 'data' => ['AccessID' => 'aa0002']],
            ],
        ];

        $profileRepo = Mockery::mock(ProfileRepositoryContract::class);
        $profileRepo->shouldReceive('getProfilesByGroupOrder')
            ->with(12, '100|200', '')
            ->once()
            ->andReturn(['profiles' => $grouped, 'anchors' => ['Leadership' => 'leadership']]);
        $profileRepo->shouldReceive('orderProfilesById')
            ->with($grouped['Leadership'], 'aa0002')
            ->once()
            ->andReturn([$grouped['Leadership'][1], $grouped['Leadership'][0]]);

        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn([]);

        $data = app(Page::class)->create(1, true, [
            'site' => [
                'id' => 12,
                'subsite-folder' => '',
            ],
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'modular-directory-1' => json_encode([
                    'group_id' => '100|200',
                    'profiles_by_accessid' => 'aa0002',
                    'columns' => 2,
                ]),
            ],
        ]);

        $this->app->instance(ProfileRepositoryContract::class, $profileRepo);

        $components = app(ModularPageRepository::class, [
            'wsuApi' => $wsuApi,
        ])->getModularComponents($data);

        $this->assertEquals('directory', $components['directory-1']['component']['filename']);
        $this->assertEquals(2, $components['directory-1']['component']['columns']);
        $this->assertEquals('aa0002', $components['directory-1']['data']['Leadership'][0]['data']['AccessID']);
    }

    #[Test]
    public function get_modular_page_components_directory_without_group_id_uses_all_groups(): void
    {
        $grouped = [
            'Staff' => [
                ['full_name' => 'Gamma', 'data' => ['AccessID' => 'aa0003']],
            ],
        ];

        $profileRepo = Mockery::mock(ProfileRepositoryContract::class);
        $profileRepo->shouldReceive('getProfilesByGroup')
            ->with(12, '')
            ->once()
            ->andReturn(['profiles' => $grouped]);

        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn([]);

        $data = app(Page::class)->create(1, true, [
            'site' => [
                'id' => 12,
                'subsite-folder' => '',
            ],
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'modular-directory' => '{}',
            ],
        ]);

        $this->app->instance(ProfileRepositoryContract::class, $profileRepo);

        $components = app(ModularPageRepository::class, [
            'wsuApi' => $wsuApi,
        ])->getModularComponents($data);

        $this->assertArrayHasKey('Staff', $components['directory']['data']);
    }

    #[Test]
    public function get_modular_page_components_contact_tables_with_and_without_toc(): void
    {
        $grouped = [
            'Administration' => [
                ['full_name' => 'Delta', 'data' => ['AccessID' => 'aa0004']],
            ],
        ];

        $profileRepo = Mockery::mock(ProfileRepositoryContract::class);
        $profileRepo->shouldReceive('getProfilesByGroupOrder')
            ->with(12, '10', '')
            ->once()
            ->andReturn([
                'profiles' => $grouped,
                'anchors' => ['Administration' => 'administration'],
            ]);
        $profileRepo->shouldReceive('getProfilesByGroup')
            ->with(12, '')
            ->once()
            ->andReturn(['profiles' => $grouped]);

        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn([]);

        $data = app(Page::class)->create(1, true, [
            'site' => [
                'id' => 12,
                'subsite-folder' => '',
            ],
            'page' => [
                'controller' => 'ChildpageController',
            ],
            'data' => [
                'modular-contact-tables-1' => json_encode([
                    'group_id' => '10',
                    'table_fields' => ['Title', 'Email'],
                    'table_name_link' => 'profile',
                ]),
                'modular-contact-tables-2' => json_encode([
                    'table_of_contents' => 'hide',
                ]),
            ],
        ]);

        $this->app->instance(ProfileRepositoryContract::class, $profileRepo);

        $components = app(ModularPageRepository::class, [
            'wsuApi' => $wsuApi,
        ])->getModularComponents($data);

        // First contact table has scoped anchors and custom table options
        $this->assertEquals('contact-tables', $components['contact-tables-1']['component']['filename']);
        $this->assertEquals(['Title', 'Email'], $components['contact-tables-1']['component']['table_fields']);
        $this->assertEquals('profile', $components['contact-tables-1']['component']['table_name_link']);
        $this->assertEquals('contact-tables-1-contents', $components['contact-tables-1']['component']['toc_id']);
        $this->assertEquals(['Administration' => 'contact-tables-1-administration'], $components['contact-tables-1']['component']['anchors']);

        // Second contact table hides TOC without affecting the first
        $this->assertEquals([], $components['contact-tables-2']['component']['anchors']);
        $this->assertArrayHasKey('Administration', $components['contact-tables-2']['data']);
    }
}
