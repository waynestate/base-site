<?php

namespace Styleguide\Pages;

use Factories\Page as PageFactory;

class ComponentNewsFeatureGrid extends Page
{
    /**
     * {@inheritdoc}
     */
    public function getPageData()
    {
        return app(PageFactory::class)->create(1, true, [
            'page' => [
                'controller' => 'ComponentNewsFeatureGridController',
                'title' => 'News Feature Grid',
                'id' => 10000,
                'content' => [
                    'main' => '<p>News Feature Grid promos.</p>',
                ],
            ],
        ]);
    }
}
