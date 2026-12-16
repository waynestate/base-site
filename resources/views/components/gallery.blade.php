{{--
    $data => array [
        ['title', 'relative_url', 'filename_alt_text']
    ]
    $component => array [
        "filename" => "gallery"
        "id" => 1234
        "columns" => 2, 3 or 4
        "imageRatio" => "square", "4:3", "3:4" or "16:9", optional, crops the thumbnails to one shape
        "classes" => optional
            "gallery-hide-titles" hides the titles under the thumbnails. They stay as lightbox captions and for screen readers
            "gallery-gold-border" adds a bottom border to the thumbnails that turns gold on hover
    ]
--}}
@php
    $gridClass = 'sm:grid-cols-2 md:grid-cols-3';
    if (!empty($component['columns']) && $component['columns'] == 2) {
        $gridClass = 'sm:grid-cols-2';
    } elseif (!empty($component['columns']) && $component['columns'] == 4) {
        $gridClass = 'sm:grid-cols-2 md:grid-cols-4';
    }

    $ratioClass = '';
    if (!empty($component['imageRatio']) && $component['imageRatio'] == 'square') {
        $ratioClass = 'aspect-square';
    } elseif (!empty($component['imageRatio']) && $component['imageRatio'] == '4:3') {
        $ratioClass = 'aspect-[4/3]';
    } elseif (!empty($component['imageRatio']) && $component['imageRatio'] == '3:4') {
        $ratioClass = 'aspect-portrait';
    } elseif (!empty($component['imageRatio']) && $component['imageRatio'] == '16:9') {
        $ratioClass = 'aspect-video';
    }
@endphp

<div class="gallery js-gallery grid gap-8 {{ $gridClass }}">
    @foreach($data as $item)
        @if(!empty($item['relative_url']))
            @php $titleId = isset($item['promo_item_id']) && !empty($item['title']) ? 'promo-'.$item['promo_item_id'] : null; @endphp
            <a href="{{ $item['relative_url'] }}" class="gallery__item" data-caption="{{ $item['title'] }}" @if($titleId) aria-labelledby="{{ $titleId }}" @endif>
                @if($ratioClass != '')
                    <div class="overflow-hidden {{ $ratioClass }}">
                        @image($item['relative_url'], $item['filename_alt_text'], 'lazy block w-full h-full object-cover')
                    </div>
                @else
                    @image($item['relative_url'], $item['filename_alt_text'], 'lazy block w-full')
                @endif
                @if(!empty($item['title']))
                    <div @if($titleId) id="{{ $titleId }}" @endif class="gallery__title">{{ $item['title'] }}</div>
                @endif
            </a>
        @endif
    @endforeach
</div>
