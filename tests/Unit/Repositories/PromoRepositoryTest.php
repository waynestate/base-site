<?php

namespace Tests\Unit\Repositories;

use PHPUnit\Framework\Attributes\Test;
use App\Repositories\PromoRepository;
use Factories\Page;
use Factories\GenericPromo;
use Tests\TestCase;
use Mockery as Mockery;
use Waynestate\Api\Connector;

final class PromoRepositoryTest extends TestCase
{
    #[Test]
    public function subsite_overriding_main_contact_social_and_under_menu(): void
    {
        // Fake return
        $return = [
            'promotions' => [
                [
                    'promo_item_id' => 1,
                    'promo_group_id' => 1,
                ],
                [
                    'promo_item_id' => 2,
                    'promo_group_id' => 2,
                ],
                [
                    'promo_item_id' => 3,
                    'promo_group_id' => 3,
                ],
                [
                    'promo_item_id' => 4,
                    'promo_group_id' => 4,
                ],
                [
                    'promo_item_id' => 5,
                    'promo_group_id' => 5,
                ],
                [
                    'promo_item_id' => 6,
                    'promo_group_id' => 6,
                ],
            ],
        ];

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'site' => [
                'id' => 2,
                'parent' => [
                    'id' => 1,
                ],
            ],
        ]);

        // Build the config
        config(['base.global' => [
            'all' => [
                'promos' => [
                    'main_contact' => [
                        'id' => 1,
                        'config' => 'limit:1',
                    ],
                    'main_social' => [
                        'id' => 2,
                        'config' => 'limit:1',
                    ],
                    'main_under_menu' => [
                        'id' => 5,
                        'config' => 'limit:1',
                    ],
                ],
            ],
            'sites' => [
                $data['site']['id'] => [
                    'promos' => [
                        'contact' => [
                            'id' => 3,
                            'merge_with_main_contact' => false,
                        ],
                        'social' => [
                            'id' => 4,
                        ],
                        'under_menu' => [
                            'id' => 6,
                            'merge_with_main_under_menu' => false,
                        ],
                    ],
                ],
            ],
        ]]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Get the promos
        $promos = app(PromoRepository::class, ['wsuApi' => $wsuApi])->getRequestData($data);

        // Make sure that the count is equal to the main config limit
        $this->assertCount(1, $promos['contact']);
        $this->assertEquals(3, $promos['contact'][3]['promo_group_id']);
        $this->assertCount(1, $promos['social']);
        $this->assertEquals(4, $promos['social'][4]['promo_group_id']);
        $this->assertCount(1, $promos['under_menu']);
        $this->assertEquals(6, $promos['under_menu'][6]['promo_group_id']);
    }

    #[Test]
    public function subsite_using_main_contact_social_and_under_menu(): void
    {
        // Fake return
        $return = [
            'promotions' => [
                [
                    'promo_item_id' => 1,
                    'promo_group_id' => 1,
                ],
                [
                    'promo_item_id' => 2,
                    'promo_group_id' => 2,
                ],
                [
                    'promo_item_id' => 3,
                    'promo_group_id' => 3,
                ],
            ],
        ];

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'site' => [
                'id' => 2,
                'parent' => [
                    'id' => 1,
                ],
            ],
        ]);

        // Build the config
        config(['base.global' => [
            'all' => [
                'promos' => [
                    'main_contact' => [
                        'id' => 1,
                        'config' => 'limit:1',
                    ],
                    'main_social' => [
                        'id' => 2,
                        'config' => 'limit:1',
                    ],
                    'main_under_menu' => [
                        'id' => 3,
                        'config' => 'limit:1',
                    ],
                ],
            ],
        ]]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Get the promos
        $promos = app(PromoRepository::class, ['wsuApi' => $wsuApi])->getRequestData($data);

        // Make sure that the count is equal to the main config limit
        $this->assertCount(1, $promos['contact']);
        $this->assertEquals(1, $promos['contact'][1]['promo_group_id']);
        $this->assertCount(1, $promos['social']);
        $this->assertEquals(2, $promos['social'][2]['promo_group_id']);
        $this->assertCount(1, $promos['under_menu']);
        $this->assertEquals(3, $promos['under_menu'][3]['promo_group_id']);
    }

    #[Test]
    public function subsite_contact_merging_with_main_contact_and_under_menu(): void
    {
        // Fake return
        $return = [
            'promotions' => [
                [
                    'promo_item_id' => 1,
                    'promo_group_id' => 1,
                ],
                [
                    'promo_item_id' => 2,
                    'promo_group_id' => 2,
                ],
                [
                    'promo_item_id' => 3,
                    'promo_group_id' => 3,
                ],
                [
                    'promo_item_id' => 4,
                    'promo_group_id' => 4,
                ],
            ],
        ];

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'site' => [
                'id' => 2,
                'parent' => [
                    'id' => 1,
                ],
            ],
        ]);

        // Build the config
        config(['base.global' => [
            'all' => [
                'promos' => [
                    'main_contact' => [
                        'id' => 1,
                        'config' => 'limit:1',
                    ],
                    'main_under_menu' => [
                        'id' => 3,
                        'config' => 'limit:1',
                    ],
                ],
            ],
            'sites' => [
                $data['site']['id'] => [
                    'promos' => [
                        'contact' => [
                            'id' => 2,
                            'merge_with_main_contact' => true,
                        ],
                        'under_menu' => [
                            'id' => 4,
                            'merge_with_main_under_menu' => true,
                        ],
                    ],
                ],
            ],
        ]]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Get the promos
        $promos = app(PromoRepository::class, ['wsuApi' => $wsuApi])->getRequestData($data);

        $this->assertCount(2, $promos['contact']);
        $this->assertCount(2, $promos['under_menu']);
    }

    #[Test]
    public function subsite_contact_merging_with_no_main_contact(): void
    {
        // Fake return
        $return = [
            'promotions' => [
                [
                    'promo_item_id' => 2,
                    'promo_group_id' => 2,
                ],
            ],
        ];

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'site' => [
                'id' => 2,
                'parent' => [
                    'id' => 1,
                ],
            ],
        ]);

        // Build the config
        config(['base.global' => [
            'all' => [
                'promos' => [
                    'main_contact' => [
                        'id' => null,
                        'config' => 'limit:1',
                    ],
                ],
            ],
            'sites' => [
                $data['site']['id'] => [
                    'promos' => [
                        'contact' => [
                            'id' => 2,
                            'merge_with_main_contact' => true,
                        ],
                    ],
                ],
            ],
        ]]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Get the promos
        $promos = app(PromoRepository::class, ['wsuApi' => $wsuApi])->getRequestData($data);

        $this->assertCount(1, $promos['contact']);
    }

    #[Test]
    public function expired_promo_excluded_from_listing(): void
    {
        // Use a group id unique to this test so its cache key (derived from
        // the group id list) can't collide with another test's cached entry
        // under the array cache store, which persists across tests.
        $group_id = $this->faker->unique()->numberBetween(100000, 999999);
        $active_item_id = $this->faker->unique()->numberBetween(1, 99);

        // Fake return: one expired item, one active item, same group
        $return = [
            'promotions' => [
                [
                    'promo_item_id' => $active_item_id + 1,
                    'promo_group_id' => $group_id,
                    'end_date' => now()->subDays(2)->format('Y-m-d H:i:s'),
                    'display_end_date' => '0000-00-00 00:00:00',
                ],
                [
                    'promo_item_id' => $active_item_id,
                    'promo_group_id' => $group_id,
                    'end_date' => '',
                    'display_end_date' => '0000-00-00 00:00:00',
                ],
            ],
        ];

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'site' => [
                'id' => 2,
                'parent' => [
                    'id' => 1,
                ],
            ],
        ]);

        // Build the config
        config(['base.global' => [
            'all' => [
                'promos' => [],
            ],
            'sites' => [
                $data['site']['id'] => [
                    'promos' => [
                        // merge_with_main_contact must be explicit false here — when
                        // unset, manipulateGlobalPromos() merges in main_contact via
                        // array_merge(), which renumbers purely-integer promo_item_id
                        // keys and would make the key-based assertion below meaningless.
                        'contact' => [
                            'id' => $group_id,
                            'merge_with_main_contact' => false,
                        ],
                    ],
                ],
            ],
        ]]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Get the promos
        $promos = app(PromoRepository::class, ['wsuApi' => $wsuApi])->getRequestData($data);

        $this->assertCount(1, $promos['contact']);
        $this->assertEquals($active_item_id, $promos['contact'][$active_item_id]['promo_item_id']);
    }

    #[Test]
    public function subsite_under_menu_merging_with_no_main_under_menu(): void
    {
        // Fake return
        $return = [
            'promotions' => [
                [
                    'promo_item_id' => 2,
                    'promo_group_id' => 2,
                ],
            ],
        ];

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'site' => [
                'id' => 2,
                'parent' => [
                    'id' => 1,
                ],
            ],
        ]);

        // Build the config
        config(['base.global' => [
            'all' => [
                'promos' => [
                    'main_under_menu' => [
                        'id' => null,
                        'config' => 'limit:1',
                    ],
                ],
            ],
            'sites' => [
                $data['site']['id'] => [
                    'promos' => [
                        'under_menu' => [
                            'id' => 2,
                            'merge_with_main_under_menu' => true,
                        ],
                    ],
                ],
            ],
        ]]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Get the promos
        $promos = app(PromoRepository::class, ['wsuApi' => $wsuApi])->getRequestData($data);

        $this->assertCount(1, $promos['under_menu']);
    }

    #[Test]
    public function getting_single_promo_should_return_array(): void
    {
        $promo_return = app(GenericPromo::class)->create(1, true);

        // Fake return
        $return = [
            'promotion' => $promo_return,
        ];

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.info', Mockery::type('array'))->once()->andReturn($return);


        // Get the promo
        $single_promo = app(PromoRepository::class, ['wsuApi' => $wsuApi])->getPromoView($this->faker->randomDigit());
        $promo['promotion'] = $single_promo['promo'];

        $this->assertEquals($promo, ['promotion' => $promo_return]);
    }

    #[Test]
    public function getting_promo_view_with_invalid_id_should_return_blank_without_calling_api(): void
    {
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldNotReceive('sendRequest');

        $promoRepository = app(PromoRepository::class, ['wsuApi' => $wsuApi]);

        $this->assertEquals(['promotion' => [], 'promo' => []], $promoRepository->getPromoView("42' AND 1=1"));
        $this->assertEquals(['promotion' => [], 'promo' => []], $promoRepository->getPromoView(''));
    }

    #[Test]
    public function expired_single_promo_should_be_filtered_out(): void
    {
        $promo_return = app(GenericPromo::class)->create(1, true, [
            'end_date' => now()->subDays(2)->format('Y-m-d H:i:s'),
        ]);

        // Fake return
        $return = [
            'promotion' => $promo_return,
        ];

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.info', Mockery::type('array'))->once()->andReturn($return);

        // Get the promo
        $single_promo = app(PromoRepository::class, ['wsuApi' => $wsuApi])->getPromoView($this->faker->randomDigit());

        $this->assertEquals([], $single_promo['promo']);
    }

    #[Test]
    public function back_to_promo_page_should_return_url(): void
    {
        // The default path if no referer
        $url = app(PromoRepository::class)->getBackToPromoPage();
        $this->assertTrue($url == '');

        // If a referer is passed from a different domain
        $referer = $this->faker->url();
        $url = app(PromoRepository::class)->getBackToPromoPage($referer, 'http', 'wayne.edu', '/');
        $this->assertTrue($url == '');

        // If a referer is passed that is the same page we are on
        $referer = $this->faker->url();
        $parsed = parse_url($referer);
        $url = app(PromoRepository::class)->getBackToPromoPage($referer, $parsed['scheme'], $parsed['host'], $parsed['path']);
        $this->assertTrue($url == '');

        // If referer is passed from the same domain that the site is on
        $referer = $this->faker->url();
        $parsed = parse_url($referer);
        $url = app(PromoRepository::class)->getBackToPromoPage($referer, $parsed['scheme'], $parsed['host'], $this->faker->word());
        $this->assertEquals($referer, $url);
    }

    #[Test]
    public function restrict_rotating_hero(): void
    {
        // Fake return
        $return = [
            'promotions' => [
                [
                    'promo_item_id' => 1,
                    'promo_group_id' => 1,
                ],
                [
                    'promo_item_id' => 2,
                    'promo_group_id' => 2,
                ],
                [
                    'promo_item_id' => 3,
                    'promo_group_id' => 3,
                ],
            ],
        ];

        // Build the config
        config(['base.global' => [
            'all' => [
                'promos' => [
                    'hero' => [
                        'id' => null,
                        'config' => '|limit:1',
                    ],
                ],
            ],
        ]]);

        config(['base.hero_rotating_controllers' => ['ChildpageController']]);
        config(['base.hero_rotating_limit' => 3]);

        // Create a fake data request
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
            ],
        ]);

        // Get the global promos config
        $config = config('base.global');

        // Set all the groups
        $groups = $config['all']['promos'];

        $group_config = collect($groups)->mapWithKeys(function ($group, $name) use ($config, $data) {
            $value = !empty($group['config']) ? $group['config'] : null;
            return [$name => str_replace('{$page_id}', $data['page']['id'], $value)];
        })->reject(function ($value) {
            return empty($value);
        })->toArray();

        if (in_array($data['page']['controller'], config('base.hero_rotating_controllers'))) {
            $group_config = str_replace('|limit:1', '|limit:'.config('base.hero_rotating_limit'), $group_config);
        }

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Get the promos
        $promos = app(PromoRepository::class, ['wsuApi' => $wsuApi])->getRequestData($data);

        $this->assertEquals($group_config['hero'], '|limit:'.config('base.hero_rotating_limit'));
        $this->assertTrue((in_array($data['page']['controller'], config('base.hero_rotating_controllers'))));
    }

    #[Test]
    public function replace_global_hero_with_component_hero(): void
    {
        $page_id = $this->faker->numberbetween(10, 50);
        $promo_group_id = $this->faker->numberbetween(1, 3);

        // Fake return
        $return['promotions'] = app(GenericPromo::class)->create(1, false, [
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
            'hero' => app(GenericPromo::class)->create(2, false),
            'data' => [
                'modular-hero-1' => json_encode([
                    'id' => $promo_group_id,
                    'config' => 'limit:2',
                ]),
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Get the promos
        $promos = app(PromoRepository::class, ['wsuApi' => $wsuApi])->getRequestData($data);

        // Assert that the (empty) modular hero component replaces the global hero
        $this->assertEmpty($promos['hero'] ?? []);
    }

    #[Test]
    public function page_config_assigned_to_global_promos(): void
    {
        $page_id = $this->faker->numberbetween(10, 50);
        $promo_group_id = $this->faker->numberbetween(1, 3);

        // Fake return
        $return['promotions'] = app(GenericPromo::class)->create(1, false, [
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
            ],
            'data' => [
                'modular-page-config' => '{
                    "showPageTitle": false,
                }',
            ],
        ]);

        // Mock the connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.listing', Mockery::type('array'))->once()->andReturn($return);

        // Get the promos
        $promos = app(PromoRepository::class, ['wsuApi' => $wsuApi])->getRequestData($data);

        $this->assertTrue(!empty($promos['page_config']));
    }

    #[Test]
    public function getting_single_promo_that_doesnt_exist_should_be_cached_and_not_fall_back_to_the_stale_copy(): void
    {
        config(['cache.ttl' => 60]);

        $id = $this->faker->randomDigit();

        // The promo exists, then is removed after the cache expires, and the "not found" answer should be cached
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.info', Mockery::type('array'))->twice()->andReturn(['promotion' => app(GenericPromo::class)->create(1, true)], $this->promoNotFoundError());

        $promoRepository = app(PromoRepository::class, ['wsuApi' => $wsuApi]);

        $this->assertNotEmpty($promoRepository->getPromoView($id)['promo']);

        $this->travel(61)->seconds();

        // Triggers SWR and queues the deferred refresh that sees the promo was removed
        $promoRepository->getPromoView($id);
        app(\Illuminate\Support\Defer\DeferredCallbackCollection::class)->invoke();

        $promo = $promoRepository->getPromoView($id);
        $this->assertEmpty($promo['promo']);
        $this->assertArrayNotHasKey('api_failed', $promo);

        // Cached, so this doesn't go back to the API
        $this->assertEmpty($promoRepository->getPromoView($id)['promo']);

        $this->travelBack();
    }

    #[Test]
    public function getting_single_promo_with_api_error_should_fall_back_to_the_stale_copy(): void
    {
        config(['cache.ttl' => 60]);

        $id = $this->faker->randomDigit();
        $promo_return = app(GenericPromo::class)->create(1, true);

        // The promo exists, then the API fails after the cache expires
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.info', Mockery::type('array'))->twice()->andReturn(['promotion' => $promo_return], $this->promoApiFailureError());

        $promoRepository = app(PromoRepository::class, ['wsuApi' => $wsuApi]);

        $promoRepository->getPromoView($id);

        $this->travel(61)->seconds();

        $promo = $promoRepository->getPromoView($id);
        app(\Illuminate\Support\Defer\DeferredCallbackCollection::class)->invoke();
        $this->assertEquals($promo_return, $promo['promo']);
        $this->assertArrayNotHasKey('api_failed', $promo);

        $this->travelBack();
    }

    #[Test]
    public function getting_single_promo_with_api_error_and_no_stale_copy_should_flag_api_failed_and_not_be_cached(): void
    {
        config(['cache.ttl' => 60]);

        $id = $this->faker->randomDigit();
        $promo_return = app(GenericPromo::class)->create(1, true);

        // The API fails once and then succeeds
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('cms.promotions.info', Mockery::type('array'))->twice()->andReturn($this->promoApiFailureError(), ['promotion' => $promo_return]);

        $promoRepository = app(PromoRepository::class, ['wsuApi' => $wsuApi]);

        $promo = $promoRepository->getPromoView($id);
        $this->assertEmpty($promo['promo']);
        $this->assertTrue($promo['api_failed']);

        // The error should not be cached, so the next request goes back to the API
        $this->assertEquals($promo_return, $promoRepository->getPromoView($id)['promo']);
    }

    /**
     * The API's answer when a promo doesn't exist or isn't active.
     */
    private function promoNotFoundError(): array
    {
        return ['error' => ['code' => '101', 'field' => 'promo_item_id', 'message' => 'Promo item not found.']];
    }

    /**
     * An API failure that isn't an answer about the promo.
     */
    private function promoApiFailureError(): array
    {
        return ['error' => ['code' => 429, 'field' => '', 'message' => 'Rate limit exceeded (HTTP 429)']];
    }
}
