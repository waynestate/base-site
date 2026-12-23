<?php

namespace Tests\Unit\Http\Middleware;

use PHPUnit\Framework\Attributes\Test;
use App\Http\Middleware\Data;
use Mockery;
use Tests\TestCase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Storage;

final class DataTest extends TestCase
{
    #[Test]
    public function data_middleware_should_run_successfully(): void
    {
        $request = new Request();
        $request = $request->create('styleguide');

        app(Data::class)->handle($request, function ($response) {
            // Controller check
            $this->assertTrue(is_string($response->controller));

            // Data check
            $this->assertTrue(is_array($response->data));
        });
    }

    #[Test]
    public function no_homepage_found_should_redirect_to_styleguide(): void
    {
        // Change the ENV so it runs through the real data middleware
        config(['app.env' => 'dev']);

        $request = new Request();
        $request = $request->create('/');

        Storage::shouldReceive('disk->exists')->andReturn(false);

        $redirect = app(Data::class)->handle($request, function () {
        });

        $this->assertEquals('styleguide', basename($redirect->headers->get('location')));
    }

    #[Test]
    public function site_methods_should_merge_with_all_methods(): void
    {
        $request = new Request();
        $request = $request->create('styleguide');

        config([
            'base.global.sites' => [
                2 => [
                    'callbacks' => [
                        '\Mocked\Method@mockMethod',
                    ],
                ],
            ],
        ]);

        $this->app->bind('Styleguide\Mocked\Method', function ($app) {
            $mock = Mockery::mock('Mocked\Method');
            $mock->shouldReceive('mockMethod')->andReturn(['mockMethod' => true]);

            return $mock;
        });

        app(Data::class)->handle($request, function ($request) {
            $this->assertTrue($request->data['base']['mockMethod']);
        });
    }

    #[Test]
    public function prefix_should_return_string(): void
    {
        $this->assertTrue(is_string(app(Data::class)->getPrefix()));
    }

    #[Test]
    public function controller_namespace_should_return_string(): void
    {
        // Test an existing app controller
        $this->assertTrue(is_string(app(Data::class)->getControllerNamespace('Controller')));

        // Test an existing styleguide controller
        $this->assertTrue(is_string(app(Data::class)->getControllerNamespace('StyleGuideController')));

        // When trying to reference a styleguide controller that doesn't exist, test that it defaults to app namespace
        $controller = ucfirst($this->faker->word()).ucfirst($this->faker->word()).ucfirst($this->faker->word());
        $namespace = app(Data::class)->getControllerNamespace($controller);
        $this->assertStringContainsString('App\Http\Controllers', $namespace);
    }

    #[Test]
    public function when_the_request_has_no_matched_route_the_path_should_be_path(): void
    {
        $actual_path = $this->faker->word();

        $request = new Request();
        $request = $request->create($actual_path);

        $path = app(Data::class)->getPathFromRequest($request);

        $this->assertEquals($path, $actual_path);
    }

    #[Test]
    public function when_the_request_has_a_matched_route_the_path_should_have_no_route_parameters(): void
    {
        $actual_path = config('base.news_view_route').'/slug-123';

        $request = new Request([], [], [], [], [], ['REQUEST_URI' => $actual_path]);

        $request->setRouteResolver(function () use ($request) {
            return (new Route('GET', config('base.news_view_route').'/{slug}-{id}', []))->bind($request);
        });

        $path = app(Data::class)->getPathFromRequest($request);

        $this->assertEquals($path, config('base.news_view_route'));
    }

    #[Test]
    public function query_string_any_should_not_override_route_any_in_path(): void
    {
        $request = Request::create('/profile/aa5629?any=other-subsite/', 'GET');
        $request->setRouteResolver(function () use ($request) {
            return (new Route('GET', '{any?}profile/{accessid?}', []))
                ->where(['any' => '.*', 'accessid' => '[a-zA-Z]{2}\d{4}'])
                ->bind($request);
        });

        $this->assertEquals('profile', app(Data::class)->getPathFromRequest($request));

        $subsiteRequest = Request::create('/subsite/profile/aa5629?any=evil/', 'GET');
        $subsiteRequest->setRouteResolver(function () use ($subsiteRequest) {
            return (new Route('GET', '{any?}profile/{accessid?}', []))
                ->where(['any' => '.*', 'accessid' => '[a-zA-Z]{2}\d{4}'])
                ->bind($subsiteRequest);
        });

        $this->assertEquals('subsite/profile', app(Data::class)->getPathFromRequest($subsiteRequest));
    }

    #[Test]
    public function meta_image_overrides_should_work(): void
    {
        $request = new Request();
        $request = $request->create('styleguide');

        // 1. Page-level meta image provided
        $this->app->bind('Styleguide\Repositories\PageRepository', function ($app) {
            $mock = Mockery::mock('Styleguide\Repositories\PageRepository');
            $mock->shouldReceive('getRequestData')->andReturn([
                'site' => [
                    'id' => 123,
                    'parent' => ['id' => null],
                    'title' => 'Site Title',
                    'subsite-folder' => null,
                ],
                'menu' => ['id' => 1],
                'data' => [
                    'meta_image' => 'page-image.png',
                    'meta_image_alt' => 'Page image alt',
                ],
                'page' => [
                    'id' => 1,
                    'description' => 'page description',
                    'title' => 'page title',
                    'controller' => 'HomepageController',
                ],
            ]);

            return $mock;
        });

        app(Data::class)->handle($request, function ($request) {
            $this->assertEquals('page-image.png', $request->data['base']['meta']['image']);
            $this->assertEquals('Page image alt', $request->data['base']['meta']['image_alt']);
        });

        // 2. Page-level empty, Site-level config provided
        config(['base.global.sites.123.meta_image' => 'site-image.png']);
        config(['base.global.sites.123.meta_image_alt' => 'Site image alt']);

        $this->app->bind('Styleguide\Repositories\PageRepository', function ($app) {
            $mock = Mockery::mock('Styleguide\Repositories\PageRepository');
            $mock->shouldReceive('getRequestData')->andReturn([
                'site' => [
                    'id' => 123,
                    'parent' => ['id' => null],
                    'title' => 'Site Title',
                    'subsite-folder' => null,
                ],
                'menu' => ['id' => 1],
                'data' => [
                    'meta_image' => '',
                    'meta_image_alt' => '',
                ],
                'page' => [
                    'id' => 1,
                    'description' => 'page description',
                    'title' => 'page title',
                    'controller' => 'HomepageController',
                ],
            ]);

            return $mock;
        });

        app(Data::class)->handle($request, function ($request) {
            $this->assertEquals('site-image.png', $request->data['base']['meta']['image']);
            $this->assertEquals('Site image alt', $request->data['base']['meta']['image_alt']);
        });

        // 3. Both empty (fallback to empty string in middleware, then global config in view)
        config(['base.global.sites.123.meta_image' => null]);
        config(['base.global.sites.123.meta_image_alt' => null]);

        app(Data::class)->handle($request, function ($request) {
            $this->assertEquals('', $request->data['base']['meta']['image']);
            $this->assertEquals('', $request->data['base']['meta']['image_alt']);
        });
    }

    #[Test]
    public function page_config_meta_image_should_override_legacy_and_site_config(): void
    {
        $request = new Request();
        $request = $request->create('styleguide');

        config(['base.global.sites.123.meta_image' => 'site-image.png']);
        config(['base.global.sites.123.meta_image_alt' => 'Site image alt']);

        $this->app->bind('Styleguide\Repositories\PageRepository', function ($app) {
            $mock = Mockery::mock('Styleguide\Repositories\PageRepository');
            $mock->shouldReceive('getRequestData')->andReturn([
                'site' => [
                    'id' => 123,
                    'parent' => ['id' => null],
                    'title' => 'Site Title',
                    'subsite-folder' => null,
                ],
                'menu' => ['id' => 1],
                'data' => [
                    'modular-page-config' => json_encode([
                        'metaImage' => 'page-config-image.png',
                        'metaImageAlt' => 'Page config image alt',
                    ]),
                    'meta_image' => 'legacy-page-image.png',
                    'meta_image_alt' => 'Legacy page image alt',
                ],
                'page' => [
                    'id' => 1,
                    'description' => 'page description',
                    'title' => 'page title',
                    'controller' => 'HomepageController',
                ],
            ]);

            return $mock;
        });

        app(Data::class)->handle($request, function ($request) {
            $this->assertEquals('page-config-image.png', $request->data['base']['meta']['image']);
            $this->assertEquals('Page config image alt', $request->data['base']['meta']['image_alt']);
        });
    }

    #[Test]
    public function page_config_without_meta_image_should_fallback_to_legacy(): void
    {
        $request = new Request();
        $request = $request->create('styleguide');

        $this->app->bind('Styleguide\Repositories\PageRepository', function ($app) {
            $mock = Mockery::mock('Styleguide\Repositories\PageRepository');
            $mock->shouldReceive('getRequestData')->andReturn([
                'site' => [
                    'id' => 123,
                    'parent' => ['id' => null],
                    'title' => 'Site Title',
                    'subsite-folder' => null,
                ],
                'menu' => ['id' => 1],
                'data' => [
                    'modular-page-config' => json_encode([
                        'showPageMenu' => false,
                    ]),
                    'meta_image' => 'legacy-page-image.png',
                    'meta_image_alt' => 'Legacy page image alt',
                ],
                'page' => [
                    'id' => 1,
                    'description' => 'page description',
                    'title' => 'page title',
                    'controller' => 'HomepageController',
                ],
            ]);

            return $mock;
        });

        app(Data::class)->handle($request, function ($request) {
            $this->assertEquals('legacy-page-image.png', $request->data['base']['meta']['image']);
            $this->assertEquals('Legacy page image alt', $request->data['base']['meta']['image_alt']);
        });
    }

    #[Test]
    public function page_config_meta_image_cleans_loose_json(): void
    {
        $request = new Request();
        $request = $request->create('styleguide');

        $this->app->bind('Styleguide\Repositories\PageRepository', function ($app) {
            $mock = Mockery::mock('Styleguide\Repositories\PageRepository');
            $mock->shouldReceive('getRequestData')->andReturn([
                'site' => [
                    'id' => 123,
                    'parent' => ['id' => null],
                    'title' => 'Site Title',
                    'subsite-folder' => null,
                ],
                'menu' => ['id' => 1],
                'data' => [
                    'modular-page-config' => "{\r\n\"metaImage\": \"cleaned-image.png\",\r\n\"metaImageAlt\": \"Cleaned alt\",\r\n}",
                ],
                'page' => [
                    'id' => 1,
                    'description' => 'page description',
                    'title' => 'page title',
                    'controller' => 'HomepageController',
                ],
            ]);

            return $mock;
        });

        app(Data::class)->handle($request, function ($request) {
            $this->assertEquals('cleaned-image.png', $request->data['base']['meta']['image']);
            $this->assertEquals('Cleaned alt', $request->data['base']['meta']['image_alt']);
        });
    }

    #[Test]
    public function page_field_overrides_should_work(): void
    {
        $request = new Request();
        $request = $request->create('styleguide');

        $this->app->bind('Styleguide\Repositories\PageRepository', function ($app) {
            $mock = Mockery::mock('Styleguide\Repositories\PageRepository');
            $mock->shouldReceive('getRequestData')->andReturn([
                'site' => [
                    'id' => 123,
                    'parent' => ['id' => null],
                    'title' => 'Site Title',
                    'subsite-folder' => null,
                ],
                'menu' => ['id' => 1],
                'data' => [
                    'page_description' => 'Custom Description',
                    'page_title' => 'Custom Title',
                ],
                'page' => [
                    'id' => 1,
                    'description' => 'Original Description',
                    'title' => 'Original Title',
                    'controller' => 'HomepageController',
                ],
            ]);

            return $mock;
        });

        app(Data::class)->handle($request, function ($request) {
            $this->assertEquals('Custom Description', $request->data['base']['page']['description']);
            $this->assertEquals('Custom Title', $request->data['base']['page']['title']);
        });
    }

    #[Test]
    public function meta_json_ld_is_set_when_page_data_contains_valid_json(): void
    {
        $request = new Request();
        $request = $request->create('styleguide');

        $json_ld = ['@context' => 'https://schema.org', '@type' => 'Person', 'name' => 'Pallav Deka'];

        $this->app->bind('Styleguide\Repositories\PageRepository', function ($app) use ($json_ld) {
            $mock = Mockery::mock('Styleguide\Repositories\PageRepository');
            $mock->shouldReceive('getRequestData')->andReturn([
                'site' => [
                    'id' => 123,
                    'parent' => ['id' => null],
                    'title' => 'Site Title',
                    'subsite-folder' => null,
                ],
                'menu' => ['id' => 1],
                'data' => [
                    'meta-json-ld' => json_encode($json_ld),
                ],
                'page' => [
                    'id' => 1,
                    'description' => 'page description',
                    'title' => 'page title',
                    'controller' => 'HomepageController',
                ],
            ]);

            return $mock;
        });

        app(Data::class)->handle($request, function ($request) use ($json_ld) {
            $this->assertEquals(
                json_encode($json_ld, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                $request->data['base']['meta']['json_ld']
            );
        });
    }

    #[Test]
    public function meta_json_ld_is_empty_when_page_data_contains_invalid_json(): void
    {
        $request = new Request();
        $request = $request->create('styleguide');

        $this->app->bind('Styleguide\Repositories\PageRepository', function ($app) {
            $mock = Mockery::mock('Styleguide\Repositories\PageRepository');
            $mock->shouldReceive('getRequestData')->andReturn([
                'site' => [
                    'id' => 123,
                    'parent' => ['id' => null],
                    'title' => 'Site Title',
                    'subsite-folder' => null,
                ],
                'menu' => ['id' => 1],
                'data' => [
                    'meta-json-ld' => 'not valid json {',
                ],
                'page' => [
                    'id' => 1,
                    'description' => 'page description',
                    'title' => 'page title',
                    'controller' => 'HomepageController',
                ],
            ]);

            return $mock;
        });

        app(Data::class)->handle($request, function ($request) {
            $this->assertEquals('', $request->data['base']['meta']['json_ld']);
        });
    }

    #[Test]
    public function meta_json_ld_is_empty_when_page_data_has_no_json_ld_key(): void
    {
        $request = new Request();
        $request = $request->create('styleguide');

        $this->app->bind('Styleguide\Repositories\PageRepository', function ($app) {
            $mock = Mockery::mock('Styleguide\Repositories\PageRepository');
            $mock->shouldReceive('getRequestData')->andReturn([
                'site' => [
                    'id' => 123,
                    'parent' => ['id' => null],
                    'title' => 'Site Title',
                    'subsite-folder' => null,
                ],
                'menu' => ['id' => 1],
                'data' => [],
                'page' => [
                    'id' => 1,
                    'description' => 'page description',
                    'title' => 'page title',
                    'controller' => 'HomepageController',
                ],
            ]);

            return $mock;
        });

        app(Data::class)->handle($request, function ($request) {
            $this->assertEquals('', $request->data['base']['meta']['json_ld']);
        });
    }

    #[Test]
    public function layout_falls_back_to_main_when_configured_layout_does_not_exist(): void
    {
        config(['base.layout' => 'contained-hero']);

        $request = Request::create('styleguide');

        app(Data::class)->handle($request, function ($request) {
            $this->assertEquals('main', $request->data['base']['layout']);
        });
    }

    #[Test]
    public function show_header_is_true_when_exclude_cookie_is_absent(): void
    {
        $request = Request::create('styleguide');

        config(['base.exclude_header_cookie' => 'mobileUser']);

        app(Data::class)->handle($request, function ($request) {
            $this->assertTrue($request->data['base']['show_header']);
        });
    }

    #[Test]
    public function show_header_is_false_when_exclude_cookie_is_present_with_null_value(): void
    {
        $request = Request::create('styleguide', 'GET', [], ['mobileUser' => null]);

        config(['base.exclude_header_cookie' => 'mobileUser']);

        app(Data::class)->handle($request, function ($request) {
            $this->assertFalse($request->data['base']['show_header']);
        });
    }

    #[Test]
    public function show_header_is_false_when_exclude_cookie_is_present_with_a_value(): void
    {
        $request = Request::create('styleguide', 'GET', [], ['mobileUser' => 'someValue']);

        config(['base.exclude_header_cookie' => 'mobileUser']);

        app(Data::class)->handle($request, function ($request) {
            $this->assertFalse($request->data['base']['show_header']);
        });
    }

    #[Test]
    public function path_with_dot_should_abort_404(): void
    {
        $this->expectException(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);

        $request = new Request();
        $request = $request->create('path/to/image.jpg');

        app(Data::class)->handle($request, function () {
        });
    }

    #[Test]
    public function seed_query_param_seeds_faker_deterministically(): void
    {
        $request1 = Request::create('styleguide', 'GET', ['seed' => 1234]);
        $value1 = null;
        app(Data::class)->handle($request1, function () use (&$value1) {
            $value1 = fake()->sentence();
        });

        $request2 = Request::create('styleguide', 'GET', ['seed' => 1234]);
        $value2 = null;
        app(Data::class)->handle($request2, function () use (&$value2) {
            $value2 = fake()->sentence();
        });

        $this->assertNotEmpty($value1);
        $this->assertEquals($value1, $value2);

        $request3 = Request::create('styleguide', 'GET', ['seed' => 5678]);
        $value3 = null;
        app(Data::class)->handle($request3, function () use (&$value3) {
            $value3 = fake()->sentence();
        });

        $this->assertNotEquals($value1, $value3);
    }

    #[Test]
    public function seed_query_param_renders_identical_styleguide_content(): void
    {
        $response1 = $this->call('GET', '/styleguide/cms/basiclayouts?seed=1234');
        $content1 = $response1->getContent();

        $response2 = $this->call('GET', '/styleguide/cms/basiclayouts?seed=1234');
        $content2 = $response2->getContent();

        $this->assertEquals(200, $response1->status());
        $this->assertEquals(200, $response2->status());
        $this->assertEquals($content1, $content2);

        $response3 = $this->call('GET', '/styleguide/cms/basiclayouts?seed=5678');
        $content3 = $response3->getContent();
        $this->assertNotEquals($content1, $content3);
    }

    public function site_css_and_site_js_should_be_null_when_app_name_is_base(): void
    {
        config(['app.name' => 'base']);

        $request = Request::create('styleguide');

        app(Data::class)->handle($request, function ($request) {
            $this->assertNull($request->data['base']['site_css']);
            $this->assertNull($request->data['base']['site_js']);
        });
    }

    #[Test]
    public function site_css_and_site_js_should_be_null_when_not_in_manifest(): void
    {
        config(['app.name' => 'custom-nonexistent-site']);

        $request = Request::create('styleguide');

        app(Data::class)->handle($request, function ($request) {
            $this->assertNull($request->data['base']['site_css']);
            $this->assertNull($request->data['base']['site_js']);
        });
    }

    #[Test]
    public function site_css_and_site_js_should_return_entry_when_in_manifest(): void
    {
        $manifest = [
            'resources/scss/nursing/main.scss' => ['file' => 'assets/main-CCCC.css'],
            'resources/js/nursing/main.js' => ['file' => 'assets/main-DDDD.js'],
        ];

        $this->assertEquals('resources/scss/nursing/main.scss', app(Data::class)->getSiteCss('nursing', $manifest));
        $this->assertEquals('resources/js/nursing/main.js', app(Data::class)->getSiteJs('nursing', $manifest));
    }

    #[Test]
    public function site_css_should_be_null_when_only_site_js_is_in_manifest(): void
    {
        $manifest = [
            'resources/js/nursing/main.js' => ['file' => 'assets/main-DDDD.js'],
        ];

        $this->assertNull(app(Data::class)->getSiteCss('nursing', $manifest));
        $this->assertEquals('resources/js/nursing/main.js', app(Data::class)->getSiteJs('nursing', $manifest));
    }

    #[Test]
    public function get_vite_manifest_returns_empty_array_when_file_does_not_exist(): void
    {
        $manifest = app(Data::class)->getViteManifest('nonexistent-manifest.json');

        $this->assertSame([], $manifest);
    }

    #[Test]
    public function site_css_and_site_js_should_be_null_when_app_name_is_empty(): void
    {
        config(['app.name' => '']);

        $this->assertNull(app(Data::class)->getSiteCss());
        $this->assertNull(app(Data::class)->getSiteJs());
    }

    #[Test]
    public function get_available_styleguide_sites_extracts_and_sorts_valid_sites_from_manifest(): void
    {
        $manifest = [
            'resources/scss/main.scss' => ['file' => 'assets/main-AAAA.css'],
            'resources/js/main.js' => ['file' => 'assets/main-BBBB.js'],
            'resources/scss/nursing/main.scss' => ['file' => 'assets/main-CCCC.css'],
            'resources/js/nursing/main.js' => ['file' => 'assets/main-DDDD.js'],
            'resources/scss/icons-column/main.scss' => ['file' => 'assets/main-EEEE.css'],
            'resources/images/background.svg' => ['file' => 'assets/background-FFFF.svg'],
        ];

        $sites = app(Data::class)->getAvailableStyleguideSites($manifest);

        $this->assertEquals([
            'icons-column' => 'Icons Column',
            'nursing' => 'Nursing',
        ], $sites);
    }

    #[Test]
    public function get_styleguide_preview_app_returns_null_when_not_in_styleguide(): void
    {
        config(['app.env' => 'local', 'app.name' => 'base']);
        unset($_SERVER['REQUEST_URI']);

        $request = Request::create('/', 'GET', ['app' => 'nursing']);

        $this->assertNull(app(Data::class)->getStyleguidePreviewApp($request, ['nursing' => 'Nursing']));
    }

    #[Test]
    public function get_styleguide_preview_app_returns_null_when_app_name_is_not_base(): void
    {
        config(['app.name' => 'nursing']);

        $request = Request::create('styleguide', 'GET', ['app' => 'nursing']);

        $this->assertNull(app(Data::class)->getStyleguidePreviewApp($request, ['nursing' => 'Nursing']));
    }

    #[Test]
    public function get_styleguide_preview_app_returns_null_when_no_query_param_or_cookie(): void
    {
        config(['app.name' => 'base']);

        $request = Request::create('styleguide', 'GET');

        $this->assertNull(app(Data::class)->getStyleguidePreviewApp($request, ['nursing' => 'Nursing']));
    }

    #[Test]
    public function get_styleguide_preview_app_returns_slug_from_query_parameter(): void
    {
        config(['app.name' => 'base']);

        $request = Request::create('styleguide', 'GET', ['app' => 'nursing']);

        $this->assertEquals('nursing', app(Data::class)->getStyleguidePreviewApp($request, ['nursing' => 'Nursing']));
    }

    #[Test]
    public function get_styleguide_preview_app_returns_slug_from_cookie_when_no_query(): void
    {
        config(['app.name' => 'base']);

        $request = Request::create('styleguide', 'GET', [], ['styleguide_app' => 'nursing']);

        $this->assertEquals('nursing', app(Data::class)->getStyleguidePreviewApp($request, ['nursing' => 'Nursing']));
    }

    #[Test]
    public function get_styleguide_preview_app_returns_null_for_invalid_site_not_in_available_sites(): void
    {
        config(['app.name' => 'base']);

        $request = Request::create('styleguide', 'GET', ['app' => 'nonexistent']);

        $this->assertNull(app(Data::class)->getStyleguidePreviewApp($request, ['nursing' => 'Nursing']));
    }

    #[Test]
    public function handle_sets_styleguide_sites_and_selected_site(): void
    {
        config(['app.name' => 'base']);

        $request = Request::create('styleguide');

        app(Data::class)->handle($request, function ($request) {
            $this->assertIsArray($request->data['base']['styleguide_sites']);
            $this->assertNull($request->data['base']['styleguide_selected_site']);
        });
    }

    #[Test]
    public function handle_does_not_set_styleguide_sites_when_not_on_base(): void
    {
        config(['app.name' => 'nursing']);

        $request = Request::create('styleguide');

        app(Data::class)->handle($request, function ($request) {
            $this->assertSame([], $request->data['base']['styleguide_sites']);
            $this->assertNull($request->data['base']['styleguide_selected_site']);
        });
    }
}
