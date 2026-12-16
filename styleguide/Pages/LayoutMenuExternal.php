<?php

namespace Styleguide\Pages;

use Factories\Page as PageFactory;

class LayoutMenuExternal extends Page
{
    /**
     * {@inheritdoc}
     */ public function getPageData()
    {
        return app(PageFactory::class)->create(1, true, [
            'page' => [
                'controller' => 'LayoutMenuExternalController',
                'title' => 'External menu icon',
                'id' => 103100102,
                'content' => [
                    'main' => '',
                ],
            ],
        ]);
    }
}
