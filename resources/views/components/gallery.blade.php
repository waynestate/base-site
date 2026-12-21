<div class="gallery js-gallery grid gap-8 {{ $gridClass }}">
    @foreach($data as $item)
        @if(!empty($item['relative_url']))
            <a href="{{ $item['relative_url'] }}" class="gallery__item" data-caption="{{ $item['title'] }}" aria-labelledby="{{ $titleId($item) }}">
                @if($ratioClass != '')
                    <div class="overflow-hidden {{ $ratioClass }}">
                        @image($item['relative_url'], $item['filename_alt_text'], 'lazy block w-full h-full object-cover')
                    </div>
                @else
                    @image($item['relative_url'], $item['filename_alt_text'], 'lazy block w-full')
                @endif
                <div id="{{ $titleId($item) }}" class="gallery__title">{{ $item['title'] }}</div>
            </a>
        @endif
    @endforeach
</div>
