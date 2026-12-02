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

        // Image
        $image = app(Button::class)->create(3, true, [
            'title' => 'Image',
            'option' => 'Image',
            'relative_url' => "/styleguide/image/600x218?text=Primary+image+only",
        ]);

        // PDF
        $pdf = app(Button::class)->create(3, true, [
            'title' => 'PDF',
            'option' => 'Image',
            'relative_url' => "/styleguide/image/600x218?text=Image+linking+to+a+pdf",
            'link' => '#.pdf',
        ]);

        // SVG overlay
        $svg = app(Button::class)->create(3, true, [
            'title' => 'SVG overlay on dark background',
            'option' => 'Image',
            'overlay' => true,
        ]);

        // Icon buttons
        $icon = app(Button::class)->create(3, true, [
            'title' => 'Icon button',
            'option' => 'Green',
            'excerpt' => 'Excerpt text here',
            'link' => '#.pdf',
            'icon' => true,
        ]);

        // Two-line button
        $two_line = app(Button::class)->create(3, true, [
            'title' => 'Two-line button',
            'option' => 'Green',
            'excerpt' => 'Excerpt text here',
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
            'button_row_0' => [
                'data' => app(Button::class)->create(3, false, [
                ]),
                'component' => [
                    'heading' => 'Default button row',
                    'filename' => 'button-row',
                    'columns' => 3
                ],
            ],
            'button_row_98' => [
                'data' => app(Button::class)->create(3, false, [
                ]),
                'component' => [
                    'heading' => 'Large button row',
                    'filename' => 'button-row',
                    'columns' => 3,
                    'buttonSize' => 'large'
                ],
            ],
            'button_row_1' => [
                'data' => app(Button::class)->create(3, false, [
                    'option' => 'Green',
                ]),
                'component' => [
                    'heading' => 'Green button row',
                    'filename' => 'button-row',
                    'columns' => 3
                ],
            ],
            'button_row_99' => [
                'data' => app(Button::class)->create(3, false, [
                    'option' => 'Green gradient',
                ]),
                'component' => [
                    'heading' => 'Green gradient button row',
                    'filename' => 'button-row',
                    'columns' => 3
                ],
            ],
            'button_row_4' => [
                'data' => $icon,
                'component' => [
                    'heading' => 'Icon buttons',
                    'filename' => 'button-row',
                ],
            ],
            'button_row_5' => [
                'data' => $two_line,
                'component' => [
                    'heading' => 'Two-line buttons',
                    'filename' => 'button-row',
                ],
            ],
            'button_row_6' => [
                'data' => $image,
                'component' => [
                    'heading' => 'Image buttons',
                    'filename' => 'button-row',
                ],
            ],
            'button_row_7' => [
                'data' => $svg,
                'component' => [
                    'heading' => 'SVG buttons',
                    'filename' => 'button-row',
                ],
            ],
            'button_row_8' => [
                'data' => $pdf,
                'component' => [
                    'heading' => 'PDF link buttons',
                    'filename' => 'button-row',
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

        return view('childpage', merge($request->data, $components));
    }
}
