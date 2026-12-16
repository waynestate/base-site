<?php

namespace Styleguide\Http\Controllers;

use Contracts\Repositories\ModularPageRepositoryContract;
use Illuminate\View\View;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Faker\Factory;
use Factories\Button;

class ComponentButtonsRowController extends Controller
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
        $request->data['base']['page']['content']['main'] = '
<p>This component displays a row of buttons, in any of the available styles.</p>
';

        // Image
        $image[1] = app(Button::class)->create(1, true, [
            'title' => 'Image',
            'option' => 'Image',
            'relative_url' => "/styleguide/image/600x218?text=Primary+image+only",
        ]);

        // PDF
        $image[2] = app(Button::class)->create(1, true, [
            'title' => 'PDF',
            'option' => 'Image',
            'relative_url' => "/styleguide/image/600x218?text=Image+linking+to+a+pdf",
            'link' => '#.pdf',
        ]);

        // SVG overlay
        $image[3] = app(Button::class)->create(1, true, [
            'title' => 'SVG overlay on dark background',
            'option' => 'Image',
            'overlay' => true,
        ]);

        // Icon buttons
        $icon[1] = app(Button::class)->create(1, true, [
            'title' => 'Icon button',
            'excerpt' => 'Excerpt text here',
            'link' => '#.pdf',
            'icon' => true,
        ]);
        $icon[2] = app(Button::class)->create(1, true, [
            'title' => 'Icon button',
            'excerpt' => 'Excerpt text here',
            'link' => '#.pdf',
            'icon' => true,
        ]);
        $icon[3] = app(Button::class)->create(1, true, [
            'title' => 'Icon button',
            'excerpt' => 'Excerpt text here',
            'link' => '#.pdf',
            'icon' => true,
        ]);

        // Two-line button
        $two_line[1] = app(Button::class)->create(1, true, [
            'title' => 'Two-line button',
            'excerpt' => 'Excerpt text here',
            'link' => '#.pdf',
        ]);
        $two_line[2] = app(Button::class)->create(1, true, [
            'title' => 'Two-line button',
            'excerpt' => 'Excerpt text here',
            'link' => '#.pdf',
        ]);
        $two_line[3] = app(Button::class)->create(1, true, [
            'title' => 'Two-line button',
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
                        'description' => '<p>Optional: add <code>"buttonSize":"large"</code> to increase the button padding.</p>',
                        'tr2' => [
                            'Page field' => 'modular-button-row-1',
                            'Data' => '{
"id":000000,
"heading":"Buttons",
"config":"limit:3",
"columns":3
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
            'heading-1' => [
                'data' => [
                    0 => [
                        'heading' => 'Standard buttons',
                    ],
                ],
                'component' => [
                    'filename' => 'heading',
                ],
            ],
            'button_row_1' => [
                'data' => app(Button::class)->create(3, false, [
                ]),
                'component' => [
                    'heading' => 'Three columns',
                    'headingLevel' => 'h3',
                    'filename' => 'button-row',
                    'columns' => 3
                ],
            ],
            'button_row_2' => [
                'data' => app(Button::class)->create(2, false, [
                ]),
                'component' => [
                    'heading' => 'Two columns',
                    'headingLevel' => 'h3',
                    'filename' => 'button-row',
                    'columns' => 2
                ],
            ],
            'button_row_3' => [
                'data' => app(Button::class)->create(1, false, [
                ]),
                'component' => [
                    'heading' => 'One column',
                    'headingLevel' => 'h3',
                    'filename' => 'button-row',
                    'columns' => 1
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
        ];

        $components = $this->components->componentClasses($components);
        $components = $this->components->componentStyles($components);

        // Assign components globally
        $request->data['base']['components'] = $components;

        return view('childpage', merge($request->data, $components));
    }
}
