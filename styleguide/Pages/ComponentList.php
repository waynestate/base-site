<?php

namespace Styleguide\Pages;

use Factories\Page as PageFactory;

class ComponentList extends Page
{
    /**
     * {@inheritdoc}
     */
    public function getPageData()
    {
        return app(PageFactory::class)->create(1, true, [
            'page' => [
                'controller' => 'ComponentListController',
                'title' => 'List',
                'id' => 10000,
                'content' => [
                    'main' => '<p>List promos.</p>',
                ],
            ],
        ]);
    }
}
