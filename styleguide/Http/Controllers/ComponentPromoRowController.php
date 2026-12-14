<?php

namespace Styleguide\Http\Controllers;

use Contracts\Repositories\ModularPageRepositoryContract;
use Illuminate\View\View;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Faker\Factory;
use Factories\GenericPromo;

class ComponentPromoRowController extends Controller
{
    /**
     * Construct the controller.
     */
    public function __construct(
        Factory $faker,
        ModularPageRepositoryContract $components
    ) {
        $this->faker['faker'] = $faker->create();
        $this->components = $components;
    }

    /**
     * Single Promo Controller
     */
    public function index(Request $request): View
    {
        $request->data['base']['page']['content']['main'] = '';

        $components = [
            'accordion' => [
                'data' => [
                    0 => [
                        'title' => 'Component configuration',
                        'promo_item_id' => 'component_config',
                        'description' => '',
                        'tr1' => [
                            'Page field' => 'modular-promo-column-1',
                            'Data' => '{
"id":000000,
"heading":"Promo column",
"config":"randomize|limit:1|youtube",
"singlePromoView":true,
"showExcerpt":true,
"showDescription":false,
"gradientOverlay":false
}',
                        ],
                        'tr2' => [
                            'Page field' => 'modular-promo-row-1',
                            'Data' => '{
"id":000000,
"heading":"Promo row",
"config":"randomize|limit:1|youtube",
"singlePromoView":true,
"showExcerpt":true,
"showDescription":false,
"imagePosition":"alternate"
}',
                        ],
                    ],
                    1 => [
                        'title' => 'Promotion group details',
                        'promo_item_id' => 'promo_details',
                        'description' => '',
                        'table' => [
                            'Title' => 'Bold text.',
                            'Link' => 'Optional external link.<br /> Component flag "singlePromoView" sets the link to the individual promo item view.',
                            'Excerpt' => 'Optional smaller text under the title.',
                            'Description' => 'Optional smaller text under the title and/or excerpt. <br /> You might use this area on a singe promo view page and hide it from the catalog component.',
                            'Primary image' => 'Minimum width of 600px jpg, png.',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                ],
            ],


            // Default promo row
            'promo_row_1' => [
                'data' => app(GenericPromo::class)->create(1, false, [
                    'excerpt' => '',
                    'link' => '#',
                ]),
                'component' => [
                    'heading' => 'Default promo row',
                    'filename' => 'promo-row',
                ],
            ],
            'accordion_101' => [
                'data' => [
                    0 => [
                        'promo_item_id' => 'component_config_promo_row_1',
                        'title' => 'Default promo row',
                        'description' => '',
                        'tr1' => [
                            'Page field' => 'modular-promo-row',
                            'Data' => '{
"id": 0,
"heading": "Default promo row"
}',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                    'classes' => '-mt-gutter-sm'
                ],
            ],


            // Gradient overlay
            'promo_row_5' => [
                'data' => app(GenericPromo::class)->create(1, false, [
                ]),
                'component' => [
                    'heading' => 'Gradient overlay',
                    'filename' => 'promo-row',
                    'gradientOverlay' => true
                ],
            ],
            'accordion_105' => [
                'data' => [
                    0 => [
                        'promo_item_id' => 'component_config_promo_row_5',
                        'title' => 'Default promo row',
                        'description' => '',
                        'tr1' => [
                            'Page field' => 'modular-promo-row',
                            'Data' => '{
"id": 0,
"heading": "Gradient overlay promo row",
"gradientOverlay": true
}',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                    'classes' => '-mt-gutter-sm'
                ],
            ],



            // Small image
            'promo_row_2' => [
                'data' => app(GenericPromo::class)->create(1, false, [
                    'excerpt' => '',
                    'link' => '#',
                ]),
                'component' => [
                    'heading' => 'Small image',
                    'filename' => 'promo-row',
                    'imageSize' => 'small'
                ],
            ],
            'accordion_102' => [
                'data' => [
                    0 => [
                        'promo_item_id' => 'component_config_promo_row_2',
                        'title' => 'Small image configuration',
                        'description' => '',
                        'tr1' => [
                            'Page field' => 'modular-promo-row',
                            'Data' => '{
"id": 0,
"heading": "Default promo row"
}',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                    'classes' => '-mt-gutter-sm'
                ],
            ],


            // Right-aligned image
            'promo_row_3' => [
                'data' => app(GenericPromo::class)->create(1, false, [
                    'excerpt' => '',
                    'link' => '#',
                ]),
                'component' => [
                    'heading' => 'Right-aligned image',
                    'filename' => 'promo-row',
                    'imagePosition' => 'right'
                ],
            ],
            'accordion_103' => [
                'data' => [
                    0 => [
                        'promo_item_id' => 'component_config_promo_row_3',
                        'title' => 'Right-aligned image configuration',
                        'description' => '',
                        'tr1' => [
                            'Page field' => 'modular-promo-row',
                            'Data' => '{
"id": 0,
"heading": "Default promo row"
}',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                    'classes' => '-mt-gutter-sm'
                ],
            ],


            // Alternating images
            'promo_row_4' => [
                'data' => app(GenericPromo::class)->create(3, false, [
                    'excerpt' => '',
                    'link' => '#',
                ]),
                'component' => [
                    'heading' => 'Alternating images',
                    'filename' => 'promo-row',
                    'imagePosition' => 'alternate',
                ],
            ],
            'accordion_104' => [
                'data' => [
                    0 => [
                        'promo_item_id' => 'component_config_promo_row_4',
                        'title' => 'Alternating images configuration',
                        'description' => '',
                        'tr1' => [
                            'Page field' => 'modular-promo-row',
                            'Data' => '{
"id": 0,
"heading": "Default promo row"
}',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                    'classes' => '-mt-gutter-sm'
                ],
            ],

            // Alternating small images
            'promo_row_45' => [
                'data' => app(GenericPromo::class)->create(3, false, [
                    'excerpt' => '',
                    'link' => '#',
                ]),
                'component' => [
                    'heading' => 'Alternating small images',
                    'filename' => 'promo-row',
                    'imagePosition' => 'alternate',
                    'imageSize' => 'small'
                ],
            ],
            'accordion_1045' => [
                'data' => [
                    0 => [
                        'promo_item_id' => 'component_config_promo_row_45',
                        'title' => 'Alternating images configuration',
                        'description' => '',
                        'tr1' => [
                            'Page field' => 'modular-promo-row',
                            'Data' => '{
"id": 0,
"heading": "Default promo row"
}',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                    'classes' => '-mt-gutter-sm'
                ],
            ],

            // No image
            'promo_row_6' => [
                'data' => app(GenericPromo::class)->create(1, false, [
                    'relative_url' => '',
                    'link' => '',
                    'excerpt' => '',
                    'youtube_id' => '',
                    'title' => 'Promo row item title',
                    'description' => $this->faker['faker']->paragraph(8).' <a href="#">'.$this->faker['faker']->sentence.'</a>',
                ]),
                'component' => [
                    'heading' => 'No image',
                    'filename' => 'promo-row',
                ],
            ],
            'accordion_106' => [
                'data' => [
                    0 => [
                        'promo_item_id' => 'component_config_promo_row_6',
                        'title' => 'No image configuration',
                        'description' => '',
                        'tr1' => [
                            'Page field' => 'modular-promo-row',
                            'Data' => '{
"id": 0,
"heading": "Default promo row"
}',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                    'classes' => '-mt-gutter-sm'
                ],
            ],


        ];

        $components = $this->components->componentClasses($components);
        $components = $this->components->componentStyles($components);

        // Assign components globally
        $request->data['base']['components'] = $components;

        return view('childpage', merge($request->data));
    }
}
