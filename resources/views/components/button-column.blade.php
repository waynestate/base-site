@php
    // NOTE: consider if we can use a laravel section instead of @php
    // @section('docblock')
    // @endsection

    // DOC BLOCK GOAL:    
    // - populate the styleguide promo config documentation
    // - populate the styleguide component config documentation
    // - Stretch goal: Define and display all variants of a component in the styleguide

    /* ----------------------------
     * Promo group requirements
     * ---------------------------- */
    $base['docs']['button-column']['promo_group'] = [
        // component or file name
        "page_field_label" => "modular-button-column",

        // Select which page the promos go on, not always true
        "per_page" => 1, 

        // Promotion group title
        "title" => "Buttons", 

        // "dropdown_options" => 'Default, Green, Green gradient, Image', (How CMS reads it)
        "options" => ["Default", "Green", "Green gradient", "Gold gradient", "Image"],

        // would we need to define fields twice?
        "fields" => "title, link, excerpt, filename, secondary_image, option, is_active",
        "field_info" => [
            "title" => "Button text",
            "link" => "URL",
            "excerpt" => "Optional 2-3 word second line of text",
            "options" => "", // Expose options"
            "filename_url" => [
                "filetypes" => ["png", "svg"],
                "size" => "40x40px",
                "description" => "<strong>Icons:</strong> 40x40px PNG, SVG; Uploaded images&nbsp;show as icons by default.<br /> <strong>Image option:</strong> 600x218px JPG or PNG with descriptive alternative text.<br /> (Text within the image is not allowed; it cannot maintain readability when scaled.)",
            ],
            "secondary_image" => [
                "filetypes" => ["svg"],
                "size" => "", // don't know the size off the top of my head
                "description" =>"<strong>SVG Overlay option:</strong> Image of the same dimensions as the primary image.<br /> Text as SVG is allowed; it is scalable. You must verify contrast between the background and overlay to meet accessibility standards.<br /> (Secondary image alternative text not used)",
            ]
        ]
    ];

    /* ----------------------------
     * Component config 
     * ---------------------------- */
    $base['docs']['button-column']['component_config'] = [
        "id" => [
            "type" => "integer",
        ],
        "heading" => [
            "type" => "string",
        ],
        "buttonSize" => [
            "values" => ["default", "large"],
            "type" => "string",
        ],
        "columns" => [
            "min_range" => 1,
            "max_range" => 4,
            "type" => "integer"
        ]
    ];

    dump($base['docs']);
@endphp

@php
    $sizeClass = !empty($component['buttonSize']) ? ' button--'.$component['buttonSize'] : '';
@endphp

<ul class="grid grid-cols-1 gap-4 gap-y-2 xl:mx-0 items-start">
    @foreach($data as $button)
        <li class="block">
            @if(!empty($button['option']) && $button['option'] === 'Image')
                @include('components.buttons.image', ['button' => $button, 'class' => 'w-full'])
            @elseif(!empty($button['option']) && $button['option'] != 'Default')
                @include('components.buttons.default', ['button' => $button, 'class' => 'w-full '.\Illuminate\Support\Str::slug($button['option']).'-button'.$sizeClass])
            @else
                @include('components.buttons.default', ['button' => $button, 'class' => 'w-full'.$sizeClass])
            @endif
        </li>
    @endforeach
</ul>
