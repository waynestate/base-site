<?php

namespace Styleguide\Http\Controllers;

use Illuminate\View\View;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Faker\Factory;
use Factories\ArticleComponent;

class ComponentNewsFeatureGridController extends Controller
{
    /**
     * Construct the controller.
     */
    public function __construct(Factory $faker)
    {
        $this->faker['faker'] = $faker->create();
    }

    /**
     * Article Listing Controller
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
                            'Page field' => 'modular-news-feature-grid-1',
                            'Data' => '{
"heading":"News Feature Grid",
"limit":8,
"list_position":"right",
"show_more":true
}',
                        ],
                    ],
                    1 => [
                        'title' => 'News grid options',
                        'promo_item_id' => 'promo_details',
                        'description' => '',
                        'table' => [
                            'News Manager' => 'Uses the site’s configured News Manager feed by default. No ID is needed. Set news_id to use a different News Manager application.',
                            'list_position' => 'off (default), right, or left. On mobile, the list follows the featured grid.',
                            'limit' => 'Total stories to fetch. The first three appear in the grid; remaining stories appear as text links when the list is enabled. Use 8 for three grid stories and five list links.',
                            'show_more' => 'true (default) shows the More news button below the list, or below the featured articles when there is no list. Set to false to hide it.',
                            'link_text' => 'Optional link label. Defaults to More news.',
                            'Short feeds' => 'When there are three or fewer stories, the list is omitted and the grid uses the available width.',
                        ],
                    ],
                ],
                'component' => [
                    'filename' => 'accordion-styleguide',
                    'containerClass' => 'news-feature-grid-example',
                ],
            ],
        ];

        // Reuse the same news stories so the layout differences are easy to compare.
        $articles = app(ArticleComponent::class)->create(8, false);
        foreach (['off', 'right', 'left'] as $position) {
            $components['news-feature-grid-' . $position] = [
                'data' => $articles,
                'component' => [
                    'heading' => 'News Feature Grid - List ' . ucfirst($position),
                    'filename' => 'news-feature-grid',
                    'containerClass' => 'news-feature-grid-example',
                    'headingClass' => 'news-feature-grid-example__heading',
                    'list_position' => $position,
                ],
            ];
        }

        // Assign components globally
        $request->data['base']['components'] = $components;

        return view('childpage', merge($request->data));
    }
}
