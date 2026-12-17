{{--
    $data => array // Articles from News Manager.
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
        $defaultImage = config('base.meta_image');
        $defaultImageAlt = config('base.meta_image_alt');
        $instanceId = 'news-grid-' . (string) \Illuminate\Support\Str::uuid();
    @endphp

    <div @class(['news-feature-grid', 'news-feature-grid--with-list' => $showList, 'news-feature-grid--list-left' => $showList && $listPosition === 'left'])>
        <div class="news-feature-grid__stories">
            @if(!empty($featured))
                @php
                    $featuredId = $instanceId . '-featured';
                    $featuredImage = !empty($featured['featured']['url']) ? $featured['featured']['url'] : $defaultImage;
                    $featuredAlt = !empty($featured['featured']['url']) ? ($featured['featured']['alt_text'] ?? $defaultImageAlt) : $defaultImageAlt;
                @endphp

                <a href="{{ $featured['link'] }}" class="news-feature-grid__featured-link" aria-labelledby="{{ $featuredId }}">
                    @image($featuredImage, $featuredAlt, 'news-feature-grid__featured-image')
                    <div class="news-feature-grid__featured-overlay">
                        <div id="{{ $featuredId }}" class="news-feature-grid__featured-title">{{ $featured['title'] }}</div>
                    </div>
                </a>
            @endif

            @if($secondaryItems->isNotEmpty())
                <ul class="news-feature-grid__secondary">
                    @foreach($secondaryItems as $item)
                        @php
                            $titleId = $instanceId . '-secondary-' . $loop->index;
                            $image = !empty($item['featured']['url']) ? $item['featured']['url'] : $defaultImage;
                            $alt = !empty($item['featured']['url']) ? ($item['featured']['alt_text'] ?? $defaultImageAlt) : $defaultImageAlt;
                        @endphp

                        <li>
                            <a href="{{ $item['link'] }}" class="news-feature-grid__secondary-link" aria-labelledby="{{ $titleId }}">
                                @image($image, $alt, 'news-feature-grid__secondary-image')
                                <div id="{{ $titleId }}" class="news-feature-grid__secondary-title">{{ $item['title'] }}</div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
            @if(!$showList && ($component['show_more'] ?? true))
                <div class="news-feature-grid__more">
                    <a href="/{{ $base['site']['subsite-folder'] ?? '' }}{{ $component['news_route'] ?? config('base.news_listing_route') }}" class="button">{{ $component['link_text'] ?? 'More news' }}</a>
                </div>
            @endif
        </div>

        @if($showList)
            <div class="news-feature-grid__list">
                @include('components.news-column', ['data' => $listItems->all()])
            </div>
        @endif
    </div>
@endif
