{{--
    $data => array // Article items from the "id" field.
    $component => array // list_position: off (default), left, or right.
    // show_more: true (default) or false to hide the More news button.
    // limit controls the total stories fetched (3 grid stories + remaining list stories).
--}}
@if(!empty($data))
    @php
        $items = collect($data)->values();
        $featured = $items->first();
        $secondaryItems = $items->skip(1)->take(2);
        $listPosition = $component['list_position'] ?? 'off';
        $listItems = in_array($listPosition, ['left', 'right'], true) ? $items->skip(3) : collect();
        $showList = $listItems->isNotEmpty();
        $instanceId = 'news-grid-' . (string) \Illuminate\Support\Str::uuid();
    @endphp

    <div @class(['news-featured-grid', 'grid gap-8 lg:grid-cols-2' => $showList])>
        <div @class(['min-w-0', 'lg:order-2' => $showList && $listPosition === 'left'])>
            @if(!empty($featured))
                @php
                    $featuredId = $instanceId . '-featured';
                    $featuredImage = $featured['featured']['url'] ?? 'https://wayne.edu/opengraph/wsu-social-share.png';
                    $featuredAlt = $featured['featured']['alt_text'] ?? 'Wayne State University';
                @endphp

                <a href="{{ $featured['link'] }}" class="relative block mb-6 bg-green-800 group" aria-labelledby="{{ $featuredId }}">
                    @image($featuredImage, $featuredAlt, 'block lazy w-full')
                    <div class="bg-gradient-darkest absolute inset-x-0 bottom-0">
                        <div id="{{ $featuredId }}" class="w-full text-white font-bold relative text-xl p-4 pt-8 group-hover:underline">{{ $featured['title'] }}</div>
                    </div>
                </a>
            @endif

            @if($secondaryItems->isNotEmpty())
                <ul class="grid gap-6 md:grid-cols-2">
                    @foreach($secondaryItems as $item)
                        @php
                            $titleId = $instanceId . '-secondary-' . $loop->index;
                            $image = $item['featured']['url'] ?? 'https://wayne.edu/opengraph/wsu-social-share.png';
                            $alt = $item['featured']['alt_text'] ?? 'Wayne State University';
                        @endphp

                        <li>
                            <a href="{{ $item['link'] }}" class="block group" aria-labelledby="{{ $titleId }}">
                                @image($image, $alt, 'block lazy w-full aspect-[16/9] object-cover')
                                <div id="{{ $titleId }}" class="mt-2 font-bold leading-snug text-green-800 group-hover:underline">{{ $item['title'] }}</div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
            @if(!$showList && ($component['show_more'] ?? true))
                <div class="mt-6">
                    <a href="/{{ $base['site']['subsite-folder'] ?? '' }}{{ $component['news_route'] ?? config('base.news_listing_route') }}" class="button">{{ $component['link_text'] ?? 'More news' }}</a>
                </div>
            @endif
        </div>

        @if($showList)
            <div @class(['min-w-0', 'lg:order-1' => $listPosition === 'left'])>
                @include('components.news-column', ['data' => $listItems->all()])
            </div>
        @endif
    </div>
@endif
