<?php

namespace Styleguide\Http\Controllers;

use Contracts\Repositories\ModularPageRepositoryContract;
use Illuminate\View\View;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Faker\Factory;
use Factories\Button;

class ComponentButtonsController extends Controller
{
    /**
     * Construct the controller.
     */
    public function __construct(
        Factory $faker,
        ModularPageRepositoryContract $components
    ) {
        $this->faker = $faker->create();
        $this->components = $components;
    }

    /**
     * Display an example table stack.
     */
    public function index(Request $request): View
    {
        // Large buttons page
        $isLarge = $request->data['base']['page']['id'] === 114100200;

        $request->data['base']['page']['content']['main'] = '
<p>An overview of available button styles.</p>
';

        // Default button
        $default[1] = app(Button::class)->create(1, true, [
            'title' => 'Default button',
            'option' => 'Default',
        ]);

        // Two-line button
        $two_line = app(Button::class)->create(3, true, [
            'title' => 'Two-line button',
            'option' => 'Green',
            'excerpt' => 'Excerpt text here',
            'link' => '#.pdf',
        ]);

        // Icon buttons
        $icon = app(Button::class)->create(3, true, [
            'title' => 'Icon button',
            'option' => 'Green',
            'excerpt' => 'Excerpt text here',
            'link' => '#.pdf',
            'icon' => true,
        ]);

        // Image
        $image = app(Button::class)->create(3, true, [
            'title' => 'Image',
            'option' => 'Image',
            'relative_url' => "/styleguide/image/600x218?text=Primary+image+only",
        ]);

        // SVG overlay
        $svg = app(Button::class)->create(3, true, [
            'title' => 'SVG overlay on dark background',
            'option' => 'Image',
            'overlay' => true,
        ]);

        // PDF
        $pdf = app(Button::class)->create(3, true, [
            'title' => 'PDF',
            'option' => 'Image',
            'relative_url' => "/styleguide/image/600x218?text=Image+linking+to+a+pdf",
            'link' => '#.pdf',
        ]);

        // Use them as components
        $components = [
            'accordion' => [
                'data' => [
                    2 => [
                        'promo_item_id' => 'component_config',
                        'title' => 'Component configuration',
                        'description' => $isLarge
                            ? '<p>Add <code>"buttonSize":"large"</code> to increase the button padding.</p>'
                            : '<p>Optional: add <code>"buttonSize":"large"</code> to increase the button padding.</p>',
                        'tr1' => [
                            'Page field' => 'modular-button-column-1',
                            'Data' => '{
"id":000000,
"heading":"Buttons",
"config":"limit:3"'.($isLarge ? ',
"buttonSize":"large"' : '').'
}',
                        ],
                        'tr2' => [
                            'Page field' => 'modular-button-row-1',
                            'Data' => '{
"id":000000,
"heading":"Buttons",
"config":"limit:3",
"columns":3'.($isLarge ? ',
"buttonSize":"large"' : '').'
}',
                        ],
                    ],
                    1 => [
                        'promo_item_id' => 'promo_details',
                        'title' => 'Promotion group details',
                        'description' => '',
                        'table' => [
                            'Title' => 'Text to appear on the button.',
                            'Link' => 'Your URL. When linking to a pdf, "(pdf)" is added automatically.',
                            'Excerpt' => 'Add a 2-3 word second line of text.',
                            'Options' => 'Default: Default, Green, Image, Green gradient',
                            'Primary image' => 'Icons: 40x40px PNG, SVG <br /> Images: 600x218px JPG, PNG recommended with descriptive alternative text. <br /> Text within the image is not allowed; it cannot maintain readability when scaled.',
                            'Secondary image' => 'SVG overlay image of the same dimensions as the primary image. <br /> Text can be used within the SVG because it is scalable. You must provide enough contrast between the background and overlay image to meet accessibility standards. Secondary image alternative text not used.',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                ],
            ],
            'button_row_1' => [
                'data' => app(Button::class)->create(3, false, [
                ]),
                'component' => [
                    'heading' => 'Default button row',
                    'filename' => 'button-row',
                    'columns' => 3
                ],
            ],


            // Default button row accordion
            'accordion-101' => [
                'data' => [
                    0 => [
                        'promo_item_id' => 'component_config_button_row_1',
                        'title' => 'Default button row configuration',
                        'description' => '',
                        'tr1' => [
                            'Page field' => 'modular-button-row',
                            'Data' => '{
"id": 0,
"heading": "Default button row"
"columns": 3,
}',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                    'classes' => '-mt-gutter-sm'
                ],
            ],


            // Large button row
            'button_row_2' => [
                'data' => app(Button::class)->create(3, false, [
                ]),
                'component' => [
                    'heading' => 'Large button row',
                    'filename' => 'button-row',
                    'columns' => 3,
                    'buttonSize' => 'large'
                ],
            ],
            'accordion-102' => [
                'data' => [
                    0 => [
                        'promo_item_id' => 'component_config_button_row_2',
                        'title' => 'Large button row configuration',
                        'description' => '',
                        'tr1' => [
                            'Page field' => 'modular-button-row',
                            'Data' => '{
"id": 0,
"heading": "Large button row"
"columns": 3,
"buttonSize": "large"
}',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                    'classes' => '-mt-gutter-sm'
                ],
            ],
            

            // Green button row
            'button_row_3' => [
                'data' => app(Button::class)->create(3, false, [
                    'option' => 'Green',
                ]),
                'component' => [
                    'heading' => 'Green button row',
                    'filename' => 'button-row',
                    'columns' => 3
                ],
            ],
            'accordion-103' => [
                'data' => [
                    0 => [
                        'promo_item_id' => 'component_config_button_row_3',
                        'title' => 'Green button row configuration',
                        'description' => '',
                        'tr1' => [
                            'Page field' => 'modular-button-row',
                            'Data' => '{
"id": 0,
"heading": "Green button row"
"columns": 3,
"option": "green"
}

// Or select "Green" from the button drop-down options instead of setting the component option.
',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                    'classes' => '-mt-gutter-sm'
                ],
            ],


            // Green gradient button row
            'button_row_4' => [
                'data' => app(Button::class)->create(3, false, [
                    'option' => 'Green gradient',
                ]),
                'component' => [
                    'heading' => 'Green gradient button row',
                    'filename' => 'button-row',
                    'columns' => 3
                ],
            ],
            'accordion-104' => [
                'data' => [
                    0 => [
                        'promo_item_id' => 'component_config_button_row_4',
                        'title' => 'Green gradient button row configuration',
                        'description' => '',
                        'tr1' => [
                            'Page field' => 'modular-button-row',
                            'Data' => '{
"id": 0,
"heading": "Green gradient button row"
"columns": 3,
"option": "green gradient"
}

// Or select "Green gradient" from the button drop-down options instead of setting the component option.
',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                    'classes' => '-mt-gutter-sm'
                ],
            ],


            // Gold button row 
            'button_row_5' => [
                'data' => app(Button::class)->create(3, false, [
                    'option' => 'Gold',
                ]),
                'component' => [
                    'heading' => 'Gold button row',
                    'filename' => 'button-row',
                    'columns' => 3
                ],
            ],
            'accordion-105' => [
                'data' => [
                    0 => [
                        'promo_item_id' => 'component_config_button_row_5',
                        'title' => 'Gold button row configuration',
                        'description' => '',
                        'tr1' => [
                            'Page field' => 'modular-button-row',
                            'Data' => '{
"id": 0,
"heading": "Gold button row"
"columns": 3,
"option": "gold"
}

// Or select "Gold" from the button drop-down options instead of setting the component option.
',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                    'classes' => '-mt-gutter-sm'
                ],
            ],


            // Gold gradient button row
            'button_row_6' => [
                'data' => app(Button::class)->create(3, false, [
                    'option' => 'Gold gradient',
                ]),
                'component' => [
                    'heading' => 'Gold gradient button row',
                    'filename' => 'button-row',
                    'columns' => 3
                ],
            ],
            'accordion-106' => [
                'data' => [
                    0 => [
                        'promo_item_id' => 'component_config_button_row_6',
                        'title' => 'Gold gradient button row configuration',
                        'description' => '',
                        'tr1' => [
                            'Page field' => 'modular-button-row',
                            'Data' => '{
"id": 0,
"heading": "Gold gradient button row"
"columns": 3,
"option": "gold gradient"
}

// Or select "Gold gradient" from the button drop-down options instead of setting the component option.',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                    'classes' => '-mt-gutter-sm'
                ],
            ],


            // Two line button row
            'button_row_8' => [
                'data' => $two_line,
                'component' => [
                    'heading' => 'Two-line buttons',
                    'filename' => 'button-row',
                ],
            ],
            'accordion-108' => [
                'data' => [
                    0 => [
                        'promo_item_id' => 'component_config_button_row_8',
                        'title' => 'Two line button row configuration',
                        'description' => '',
                        'tr1' => [
                            'Page field' => 'modular-button-row',
                            'Data' => '{
"id": 0,
"heading": "Two line button row"
"columns": 3,
"option": ""
}

// Use "title" and "excerpt" fields to show two-line button.
',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                    'classes' => '-mt-gutter-sm'
                ],
            ],


            // Icon button row
            'button_row_7' => [
                'data' => $icon,
                'component' => [
                    'heading' => 'Icon button row',
                    'filename' => 'button-row',
                ],
            ],
            'accordion-107' => [
                'data' => [
                    0 => [
                        'promo_item_id' => 'component_config_button_row_7',
                        'title' => 'Icon button row configuration',
                        'description' => '',
                        'tr1' => [
                            'Page field' => 'modular-button-row',
                            'Data' => '{
"id": 0,
"heading": "Icon button row"
"columns": 3,
"option": ""
}

// Icons: 40x40px PNG, SVG
// Upload a PNG or SVG as the primary image to display an icon button.
// Excerpt/second line is optional.
',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                    'classes' => '-mt-gutter-sm'
                ],
            ],


            // Image button row
            'button_row_9' => [
                'data' => $image,
                'component' => [
                    'heading' => 'Image buttons',
                    'filename' => 'button-row',
                ],
            ],
            'accordion-109' => [
                'data' => [
                    0 => [
                        'promo_item_id' => 'component_config_button_row_9',
                        'title' => 'Image button row configuration',
                        'description' => '',
                        'tr1' => [
                            'Page field' => 'modular-button-row',
                            'Data' => '{
"id": 0,
"heading": "Image button row"
"columns": 3,
"option": "Image"
}

// Images: 600x218px JPG, PNG recommended with descriptive alternative text. 
// Text within the image is not allowed; it cannot maintain readability when scaled.
',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                    'classes' => '-mt-gutter-sm'
                ],
            ],


            // SVG button row
            'button_row_10' => [
                'data' => $svg,
                'component' => [
                    'heading' => 'SVG buttons',
                    'filename' => 'button-row',
                ],
            ],
            'accordion-110' => [
                'data' => [
                    0 => [
                        'promo_item_id' => 'component_config_button_row_10',
                        'title' => 'SVG button row configuration',
                        'description' => '
<p>SVG image text is acceptable since it is scalable. Secondary image alternative text not used.<br />
You must provide enough contrast between the "background" and "SVG overlay" images to meet accessibility standards.</p>
',
                        'tr1' => [
                            'Page field' => 'modular-button-row',
                            'Data' => '{
"id": 0,
"heading": "SVG button row"
"columns": 3,
"option": ""
}

// Background image: 600x218px (JPG, PNG) recommended with descriptive alternative text. 
// SVG overlay image: Same dimensions as the primary image. 
',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                    'classes' => '-mt-gutter-sm'
                ],
            ],


            // PDF button row
            'button_row_11' => [
                'data' => $pdf,
                'component' => [
                    'heading' => 'PDF link buttons',
                    'filename' => 'button-row',
                ],
            ],
            'accordion-111' => [
                'data' => [
                    0 => [
                        'promo_item_id' => 'component_config_button_row_11',
                        'title' => 'PDF button row configuration',
                        'description' => '',
                        'tr1' => [
                            'Page field' => 'modular-button-row',
                            'Data' => '{
"id": 0,
"heading": "PDF button row"
"columns": 3,
"option": "Image"
}

// When linking to a pdf, "(pdf)" is added automatically.
',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                    'classes' => '-mt-gutter-sm'
                ],
            ],


            'promo_row_1'  => [
                'data' => [
                    0 => [
                    'title' => 'Mobile CTA buttons',
                    'description' => '
<h2>Mobile CTA buttons</h2>
<p>By default, under menu the button(s) will be injected into the page after the first <code>.content</code> paragraph.</p>
<p>To control where the buttons are added in the page, add the ID <code>mobile-cta-buttons</code> to any element and the buttons will be injected after that element.</p>
<h3>Example</h3>
<p id="mobile-cta-buttons">This is the element with the ID <code>mobile-cta-buttons</code>, the buttons will be injected after this element when the menu is collapsed.</p>
                    ',
                    ]
                ],
                'component' => [
                    'heading' => 'Mobile CTA buttons',
                    'headingClass' => 'hidden',
                    'filename' => 'promo-row',
                ],
            ],
        ];

        if ($isLarge) {
            foreach ($components as $name => $component) {
                if (str_starts_with($name, 'button_')) {
                    $components[$name]['component']['buttonSize'] = 'large';
                }
            }
        }

        $components = $this->components->componentClasses($components);
        $components = $this->components->componentStyles($components);

        // Assign components globally
        $request->data['base']['components'] = $components;

        return view('childpage', merge($request->data ));
    }
}
