<?php

namespace Styleguide\Pages;

use Factories\Page as PageFactory;

class ComponentGallery extends Page
{
    /**
     * {@inheritdoc}
     */
    public function getPageData()
    {
        return app(PageFactory::class)->create(1, true, [
            'page' => [
                'controller' => 'ComponentGalleryController',
                'title' => 'Gallery',
                'id' => 10001,
                'content' => [
                    'main' => '<p>Open promo images full size in a lightbox, with the title as the caption.</p>',
                ],
            ],
        ]);
    }
}
