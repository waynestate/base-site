<?php

namespace Styleguide\Pages;

use Factories\Page as PageFactory;

class ComponentPromoColumn extends Page
{
    /**
     * {@inheritdoc}
     */
    public function getPageData()
    {
        return app(PageFactory::class)->create(1, true, [
            'page' => [
                'controller' => 'ComponentPromoColumnController',
                'title' => 'Promo column',
                'id' => 116100300,
                'content' => [
                    'main' => '<p>Single column promo item with image or video.</p>',
                ],
            ],
        ]);
    }
}
