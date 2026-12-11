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
        <blockquote class="flex gap-x-6 border-0 m-0 p-0 relative">
            <div class="flex flex-wrap content-center w-full">
                <div class="content text-black w-full text-lg md:text-xl lg:leading-relaxed mb-4">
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

                <div class="w-full flex items-center lg:items-start gap-x-2 mb-4 lg:mb-2">
                    @if (!empty($item['relative_url']))
                        <div class="w-20 lg:w-1/4 lg:absolute top-0 right-0 shrink-0">
                            <div class="rounded-full overflow-hidden w-full pt-full relative">
                                @image($item['relative_url'], $item['filename_alt_text'], 'block inset-0 absolute z-10 w-full h-full object-cover')
                            </div>
                        </div>
                    @endif
                    <cite class="not-italic">
                        <span id="{{ $titleId }}" class="block font-bold mb-0 text-lg xl:text-xl group-hover:underline">{{ $item['title'] }}</span>
                        @if(!empty($item['description']) && !empty($item['excerpt']) && !empty($component['showDescription']) && $component['showDescription'] === true)
                            <span class="block text-black 2xl:text-lg">{!! strip_tags($item['excerpt'], ['em', 'strong', 'br', '&ldquo;', '&rdquo;']) !!}</span>
                        @endif
                    </cite>
                </div>
            </div>
            @if (!empty($item['relative_url']))
                <div class="hidden lg:block shrink-0 grow-0 w-1/4">
                    <div class="w-full pt-full">{{-- Absolute-positioned image placeholder --}}</div>
                </div>
            @endif
        </blockquote>
    @if (!empty($item['link']))
        </a>
    @else
        </div>
    @endif
    @if(!$loop->last)
        <hr class="mb-6" />
    @endif
@endforeach
