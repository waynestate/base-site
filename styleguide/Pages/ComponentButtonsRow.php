<?php

namespace Styleguide\Pages;

use Factories\Page as PageFactory;

class ComponentButtonsRow extends Page
{
    /**
     * {@inheritdoc}
     */
    public function getPageData()
    {
        return app(PageFactory::class)->create(1, true, [
            'page' => [
                'controller' => 'ComponentButtonsRowController',
                'title' => 'Buttons row',
                'id' => 114100300,
                'content' => [
                    'main' => '',
                ],
            ],
        ]);
    }
}
