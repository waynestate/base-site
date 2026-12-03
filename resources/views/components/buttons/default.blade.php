@php
    $docblock['promo_group'] = [
        'title' => 'Buttons',
        'fields' => 'title, link, excerpt, filename, secondary_image, is_active, option',
        'dropdown_options' => 'Default, Green, Green gradient, Image',
        'per_page' => 1,
        'field_info' => [
            'title' => [
                'enabled' => true,
                'description' => 'Button label.',
            ],
            'link' => [
                'enabled' => true,
                'description' => 'URL. <strong>Note:</strong> Your site appends &quot;(pdf)&quot;&nbsp;automatically for links to pdf files.'
            ],
            'excerpt' => [
                'enabled' => true,
                'description' => 'Optional. Add a 2-3 word second line of text.',
            ],
            'dropdown_options' => [
                'enabled' => true,
                'description' => 'No option selected (Gray, default), Green, Green gradient<br /> <em>Please send a request to enable: Gold, Gold gradient, Image</em>',
            ],
            'primary_image' => [
                'enabled' => true,
                'description' => '<strong>Icons:</strong> 40x40px PNG, SVG; Uploaded images&nbsp;show as icons by default.<br />
                    <strong>Image option:</strong> 600x218px JPG or PNG with descriptive alternative text.<br />
                    (Text within the image is not allowed; it cannot maintain readability when scaled.)'
            ],
            'secondary_image' => [
                'enabled' => true,
                'description' => '<strong>SVG Overlay option:</strong> Image of the same dimensions as the primary image.<br />
                    Text as SVG is allowed; it is scalable. You must verify contrast between the background and overlay to meet accessibility standards.<br />
                    (Secondary image alternative text not used)'
            ]
        ]
    ];

    $docblock['component_config'] = [
        "id" => [
            "type" => "integer",
        ],
        "heading" => [
            "type" => "string",
        ],
        "buttonSize" => [
            "type" => "string",
            "values" => ["large"]
        ],
        "columns" => [
            "type" => "integer",
            "range_bottom" => 1,
            "range_top" => 4
        ]
    ];
    dump($docblock);

    @manifest {
    "manifestVersion": 1,
        "schema": {
            "type": "object",
                "required": ["id"],
                "properties": {

        }
    }
    }
@endphp

@if(!empty($button['link']))
    <a href="{{ $button['link'] }}" class="button {{ $class }}">
        @if(!empty($button['relative_url'])) @image($button['relative_url'], $button['filename_alt_text'], 'button__image lazy') @endif

        <div class="button__title">{{ $button['title'] }}</div>
        @if(!empty($button['excerpt']))<div class="button__excerpt">{{ $button['excerpt'] }}</div>@endif
    </a>
@endif
