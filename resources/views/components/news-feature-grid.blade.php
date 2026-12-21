@if(!empty($data))
    <div @class(['news-feature-grid', 'news-feature-grid--with-list' => $showList, 'news-feature-grid--list-left' => $showList && $listPosition === 'left'])>
        <div class="news-feature-grid__stories">
            @if(!empty($featured))
                <a href="{{ $featured['link'] }}" class="news-feature-grid__featured-link" aria-labelledby="{{ $instanceId }}-featured">
                    @image($image($featured), $alt($featured), 'news-feature-grid__featured-image')
                    <div class="news-feature-grid__featured-overlay">
                        <div id="{{ $instanceId }}-featured" class="news-feature-grid__featured-title">{{ $featured['title'] }}</div>
                    </div>
                </a>
            @endif

            @if(!empty($secondaryItems))
                <ul class="news-feature-grid__secondary">
                    @foreach($secondaryItems as $item)
                        <li>
                            <a href="{{ $item['link'] }}" class="news-feature-grid__secondary-link" aria-labelledby="{{ $instanceId }}-secondary-{{ $loop->index }}">
                                @image($image($item), $alt($item), 'news-feature-grid__secondary-image')
                                <div id="{{ $instanceId }}-secondary-{{ $loop->index }}" class="news-feature-grid__secondary-title">{{ $item['title'] }}</div>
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
                <x-news-column :data="$listItems" :component="$component" :base="$base" />
            </div>
        @endif
    </div>
@endif
