<?php

namespace App\View\Components;

class ListservSubscribeRow extends BaseComponent
{
    public array $item;

    public string $formId;

    public string $headingLevel;

    public string $headingText;

    public ?string $image;

    public string $imageAlt;

    public string $actionUrl;

    public function __construct(array $data = [], array $component = [])
    {
        parent::__construct($data, $component);

        $this->item = current($data) ?: [];
        $this->formId = 'form-' . ($component['form_id'] ?? '');
        $this->headingLevel = ! empty($component['heading']) ? 'h3' : 'h2';
        $this->headingText = $this->item['title'] ?? $component['formHeading'] ?? 'Subscribe to our mailing list';
        $this->image = $this->item['relative_url'] ?? $component['image'] ?? null;
        $this->imageAlt = $this->item['filename_alt_text'] ?? 'decorative';
        $this->actionUrl = 'https://forms.wayne.edu/subscriptions/?' . http_build_query(array_merge(['list' => $component['list'] ?? ''], $component['campaign'] ?? []));
    }
}
