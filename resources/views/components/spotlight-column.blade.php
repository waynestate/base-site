{{--
    $data => array // ['title', 'excerpt', 'description', 'relative_url', 'filename_alt_text', 'link']
--}}
@props([
    'data' => [],
    'component' => [],
])
@foreach($data as $item)
    @php $titleId = 'promo-' . $item['promo_item_id']; @endphp
    @if (!empty($item['link']))
        <a href="{{ $item['link'] }}" class="group" aria-labelledby="{{ $titleId }}">
    @else
        <div>
    @endif
        <blockquote class="border-0 m-0 p-0">
            <div class="flex flex-wrap content-center w-full">
                <div class="content w-full text-black text-lg md:text-xl lg:leading-relaxed mb-4">
                    @if(!empty($item['description']) && !empty($component['showDescription']) && $component['showDescription'] === true)
                        @if (!empty($item['link']))
                            {!! preg_replace(['"<a href(.*?)>"', '"</a>"'], '', $item['description']) !!}
                        @else
                            {!! $item['description'] !!}
                        @endif
                    @else
                        @if(!empty($item['excerpt']))
                            <p>{!! strip_tags($item['excerpt'], ['em', 'strong', 'br', '&ldquo;', '&rdquo;']) !!}</p>
                        @endif
                    @endif
                </div>
                <div class="w-full flex items-center gap-x-2 mb-4">
                    @if (!empty($item['relative_url']))
                        <div class="w-20 lg:w-1/4 shrink-0">
                            <div class="rounded-full overflow-hidden w-full pt-full relative">
                                @image($item['relative_url'], $item['filename_alt_text'], 'block inset-0 absolute z-10 w-full h-full object-cover')
                            </div>
                        </div>
                    @endif
                    <cite class="not-italic">
                        <span id="{{ $titleId }}" class="block font-bold mb-0 text-lg {{ !empty($item['link']) ? 'group-hover:underline' : '' }}">{{ $item['title'] }}</span>
                        @if(!empty($item['description']) && !empty($item['excerpt']) && !empty($component['showDescription']) && $component['showDescription'] === true)
                            <span class="block text-black">{!! strip_tags($item['excerpt'], ['em', 'strong', 'br', '&ldquo;', '&rdquo;']) !!}</span>
                        @endif
                    </cite>
                </div>
            </div>
        </blockquote>
    @if (!empty($item['link']))
        </a>
    @else
        </div>
    @endif
@endforeach
