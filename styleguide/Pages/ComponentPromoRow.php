<?php

namespace Styleguide\Pages;

use Factories\Page as PageFactory;

class ComponentPromoRow extends Page
{
    /**
     * {@inheritdoc}
     */
    public function getPageData()
    {
        return app(PageFactory::class)->create(1, true, [
            'page' => [
                'controller' => 'ComponentPromoRowController',
                'title' => 'Promo row',
                'id' => 116100200,
                'content' => [
                    'main' => '<p>Single promo row with image or video.</p>',
                ],
            ],
        ]);
    }
}
