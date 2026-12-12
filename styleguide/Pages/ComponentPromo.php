<?php

namespace Styleguide\Pages;

use Factories\Page as PageFactory;

class ComponentPromo extends Page
{
    /**
     * {@inheritdoc}
     */
    public function getPageData()
    {
        return app(PageFactory::class)->create(1, true, [
            'page' => [
                'controller' => 'ComponentPromoController',
                'title' => 'Promo configurations',
                'id' => 116100100,
                'content' => [
                    'main' => '<p>Single promo item with image or video.</p>',
                ],
            ],
        ]);
    }
}
