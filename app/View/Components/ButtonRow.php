<?php

namespace App\View\Components;

use Illuminate\Support\Str;

class ButtonRow extends BaseComponent
{
    /**
     * Button option keywords and the button class each one adds.
     */
    private const BUTTON_CLASSES = [
        'green' => '--green',
        'green-gradient' => '--green-gradient',
        'gold' => '--gold',
        'gold-gradient' => '--gold-gradient',
        'image' => '--image',
    ];

    public string $colCountMd;

    public string $colCountXl;

    public string $allClasses;

    public function __construct(array $data = [], array $component = [])
    {
        parent::__construct($data, $component);

        $this->colCountMd = ! empty($component['columns']) && count($data) > 1 ? (count($data) % 2 == 0 ? '2' : '3') : '';
        $this->colCountXl = ! empty($component['columns']) ? $component['columns'] : '3';

        $buttonClass = '';
        foreach ($data as $button) {
            foreach (self::BUTTON_CLASSES as $type => $class) {
                $option = $component['option'] ?? $button['option'] ?? '';

                if (preg_match('/\b' . preg_quote(Str::slug($type), '/') . '\b/i', Str::slug($option))) {
                    $buttonClass = 'button' . $class;
                }
            }
        }

        $sizeClass = ! empty($component['buttonSize']) ? 'button--' . $component['buttonSize'] : '';
        $widthClass = ! empty($component['columns']) && $component['columns'] === 1 ? '' : 'w-full';

        $this->allClasses = implode(' ', array_filter([$buttonClass, $sizeClass, $widthClass]));
    }
}
