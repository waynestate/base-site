<?php

namespace Styleguide\Pages;

use Factories\Page as PageFactory;

class ComponentButtonsSizing extends Page
{
    /**
     * {@inheritdoc}
     */
    public function getPageData()
    {
        return app(PageFactory::class)->create(1, true, [
            'page' => [
                'controller' => 'ComponentButtonsSizingController',
                'title' => 'Large buttons',
                'id' => 114100200,
                'content' => [
                    'main' => '',
                ],
            ],
        ]);
    }
}
