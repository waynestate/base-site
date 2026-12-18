<?php

namespace Styleguide\Http\Controllers;

use Contracts\Repositories\ModularPageRepositoryContract;
use Illuminate\View\View;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Faker\Factory;
use Factories\GenericPromo;

class ComponentGalleryController extends Controller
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
     * Gallery Controller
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
                        'description' => '<p>Click an image to open it full size in a lightbox, with the title as the caption. Use the arrows, swipe or the Esc key to move through the images. Each gallery on a page opens its own set of images.</p>',
                        'tr1' => [
                            'Page field' => 'modular-gallery-1',
                            'Data' => '{
"id":000000,
"heading":"Gallery",
"config":"randomize|limit:6",
"columns":3, // 2, 3 or 4
"imageRatio":"square", // Optional, "square", "4:3", "3:4" or "16:9"
"classes":"gallery-hide-titles gallery-gold-border" // Optional, hide the titles under the images, add a bottom border that turns gold on hover
}',
                        ],
                    ],
                    1 => [
                        'title' => 'Promotion group details',
                        'promo_item_id' => 'promo_details',
                        'description' => '',
                        'table' => [
                            'Title' => 'Caption shown in the lightbox and under the image. Still needed with "gallery-hide-titles", for the caption and screen readers.',
                            'Primary image' => 'Required. Items without an image are not shown. Minimum width of 1200px jpg, png so it looks sharp full size.',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                ],
            ],
            'gallery-1' => [
                'data' => app(GenericPromo::class)->create(6, false, [
                    'excerpt' => '',
                    'link' => '#',
                ]),
                'component' => [
                    'heading' => 'Gallery, 3 columns',
                    'filename' => 'gallery',
                    'columns' => 3,
                ],
            ],
            'gallery-2' => [
                'data' => app(GenericPromo::class)->create(8, false, [
                    'excerpt' => '',
                    'link' => '#',
                ]),
                'component' => [
                    'heading' => 'Gallery, 4 columns, square images, gold border',
                    'filename' => 'gallery',
                    'columns' => 4,
                    'imageRatio' => 'square',
                    'classes' => 'gallery-gold-border',
                ],
            ],
            'gallery-3' => [
                'data' => app(GenericPromo::class)->create(6, false, [
                    'excerpt' => '',
                    'link' => '#',
                ]),
                'component' => [
                    'heading' => 'Gallery, no titles',
                    'filename' => 'gallery',
                    'columns' => 3,
                    'classes' => 'gallery-hide-titles',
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
