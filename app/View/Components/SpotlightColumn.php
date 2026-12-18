<?php

namespace App\View\Components;

class SpotlightColumn extends BaseComponent
{
    public function titleId(array $item): string
    {
        return 'promo-' . $item['promo_item_id'];
    }
}
