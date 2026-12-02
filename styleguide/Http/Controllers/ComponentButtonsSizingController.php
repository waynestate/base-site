<?php

namespace Styleguide\Http\Controllers;

use Contracts\Repositories\ModularPageRepositoryContract;
use Illuminate\View\View;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Faker\Factory;
use Factories\Button;

class ComponentButtonsSizingController extends Controller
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
            'button_row_1' => [
                'data' => app(Button::class)->create(3, false, [
                ]),
                'component' => [
                    'heading' => 'Large button row',
                    'filename' => 'button-row',
                    'columns' => 3,
                    'buttonSize' => 'large'
                ],
            ],
            'button_column_1' => [
                'data' => app(Button::class)->create(3, false, [
                ]),
                'component' => [
                    'heading' => 'Large button column',
                    'filename' => 'button-column',
                    'columns' => 3,
                    'buttonSize' => 'large',
                    'sectionClass' => 'mt:right-span-3'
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
