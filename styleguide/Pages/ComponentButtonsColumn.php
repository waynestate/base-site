<?php

namespace Styleguide\Pages;

use Factories\Page as PageFactory;

class ComponentButtonsColumn extends Page
{
    /**
     * {@inheritdoc}
     */
    public function getPageData()
    {
        return app(PageFactory::class)->create(1, true, [
            'page' => [
                'controller' => 'ComponentButtonsColumnController',
                'title' => 'Button column',
                'id' => 114100400,
                'content' => [
                    'main' => '',
                ],
            ],
        ]);
    }
}
