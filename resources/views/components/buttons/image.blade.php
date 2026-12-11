{{--
    $button => array // ['title', 'link', 'relative_url', 'secondary_relative_url']
--}}

@if(!empty($button['link']) && !empty($button['relative_url']))
    <a href="{{ $button['link'] }}" class="button {{ $class ?? '' }}">
        @image($button['relative_url'], ($button['filename_alt_text'] ? $button['filename_alt_text'] : $button['title']), 'button__image')
        @if(!empty($button['secondary_relative_url']))
            <div class="button__overlay">@image($button['secondary_relative_url'], $button['secondary_alt_text'], 'w-full')</div>
        @endif
    </a>
@endif
