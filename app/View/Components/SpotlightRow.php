<?php

namespace App\View\Components;

class SpotlightRow extends BaseComponent
{
    public function titleId(array $item): string
    {
        return 'promo-' . $item['promo_item_id'];
    }
}
