<?php

namespace Styleguide\Http\Controllers;

use Contracts\Repositories\ModularPageRepositoryContract;
use Illuminate\View\View;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Faker\Factory;

class ComponentListController extends Controller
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
     * List component styleguide page
     */
    public function index(Request $request): View
    {
        $request->data['base']['page']['content']['main'] = '
<p>Present promotional items as a simple list, offering a clean and easy to scan display.</p>
';

        $items = [
            ['title' => 'Lorem ipsum dolor sit amet', 'link' => '#'],
            ['title' => 'Consectetur adipiscing elit', 'link' => '#'],
            ['title' => 'Sed do eiusmod tempor incididunt', 'link' => '#'],
            ['title' => 'Ut enim ad minim veniam', 'link' => '#'],
            ['title' => 'Duis aute irure dolor', 'link' => '#'],
            ['title' => 'Excepteur sint occaecat cupidatat', 'link' => '#'],
        ];

        $components = [
            'accordion' => [
                'data' => [
                    0 => [
                        'title' => 'Component configuration',
                        'promo_item_id' => 'component_config',
                        'description' => '<p>Use <code>list-column</code> for a narrow list and <code>list-row</code> for a full-width list. <code>columns</code> applies to the row and can be 2 or 3.</p>
<p>Leave <code>classes</code> empty for the default, or use <code>list-dark</code> or <code>list-featured</code>. Add <code>list-none</code> to remove the bullets.</p>
<p>These classes, and <code>gold-bullets</code> and <code>green-bullets</code>, also work in page content, accordions and promo items. Put the class on a <code>&lt;div&gt;</code> around the title and list. Also available: <code>list-columns-2</code> and <code>list-columns-3</code>.</p>',
                        'tr1' => [
                            'Page field' => 'modular-list-column-1',
                            'Data' => '{
"id":000000,
"heading":"List column",
"config":"page_id|limit:6",
"classes":""
}',
                        ],
                        'tr2' => [
                            'Page field' => 'modular-list-row-1',
                            'Data' => '{
"id":000000,
"heading":"List row",
"config":"page_id|limit:6",
"classes":"",
"columns":3
}',
                        ],
                    ],
                    1 => [
                        'title' => 'Promotion group details',
                        'promo_item_id' => 'promo_details',
                        'description' => '',
                        'table' => [
                            'Title' => 'Linked text of the list item.',
                            'Link' => 'Optional. Items without a link show as plain text.',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                ],
            ],
            'list-column-1' => [
                'data' => $items,
                'component' => [
                    'heading' => 'List column',
                    'filename' => 'list-column',
                ],
            ],
            'list-column-2' => [
                'data' => $items,
                'component' => [
                    'heading' => 'List column, list-none',
                    'filename' => 'list-column',
                    'classes' => 'list-none',
                ],
            ],
            'list-row-1' => [
                'data' => $items,
                'component' => [
                    'heading' => 'List row, 2 columns',
                    'filename' => 'list-row',
                    'columns' => 2,
                    'headingClass' => 'divider-gold',
                ],
            ],
            'list-row-2' => [
                'data' => $items,
                'component' => [
                    'heading' => 'List row, 3 columns',
                    'filename' => 'list-row',
                    'columns' => 3,
                ],
            ],
            'heading-dark' => [
                'data' => [
                    0 => [
                        'heading' => 'List dark',
                    ],
                ],
                'component' => [
                    'filename' => 'heading',
                    'headingClass' => 'divider-gold',
                ],
            ],
            'list-column-3' => [
                'data' => $items,
                'component' => [
                    'heading' => 'List column dark',
                    'filename' => 'list-column',
                    'classes' => 'list-dark',
                ],
            ],
            'list-column-4' => [
                'data' => $items,
                'component' => [
                    'heading' => 'List column dark, list-none',
                    'filename' => 'list-column',
                    'classes' => 'list-dark list-none',
                ],
            ],
            'list-row-3' => [
                'data' => $items,
                'component' => [
                    'heading' => 'List row dark, 2 columns',
                    'filename' => 'list-row',
                    'columns' => 2,
                    'headingClass' => 'divider-gold',
                    'classes' => 'list-dark',
                ],
            ],
            'list-row-4' => [
                'data' => $items,
                'component' => [
                    'heading' => 'List row dark, 3 columns',
                    'filename' => 'list-row',
                    'columns' => 3,
                    'classes' => 'list-dark',
                ],
            ],
            'heading-featured' => [
                'data' => [
                    0 => [
                        'heading' => 'List featured',
                    ],
                ],
                'component' => [
                    'filename' => 'heading',
                ],
            ],
            'list-column-5' => [
                'data' => $items,
                'component' => [
                    'heading' => 'List column featured',
                    'filename' => 'list-column',
                    'classes' => 'list-featured',
                ],
            ],
            'list-column-6' => [
                'data' => $items,
                'component' => [
                    'heading' => 'List column featured, list-none',
                    'filename' => 'list-column',
                    'classes' => 'list-featured list-none',
                ],
            ],
            'list-row-5' => [
                'data' => $items,
                'component' => [
                    'heading' => 'List row featured, 2 columns',
                    'filename' => 'list-row',
                    'columns' => 2,
                    'classes' => 'list-featured',
                ],
            ],
            'list-row-6' => [
                'data' => $items,
                'component' => [
                    'heading' => 'List row featured, 3 columns',
                    'filename' => 'list-row',
                    'columns' => 3,
                    'classes' => 'list-featured',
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
