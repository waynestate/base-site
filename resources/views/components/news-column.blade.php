{{--
    $articles => array // ['link', 'title']
    $url => string '/news/'
    $link_text => string // 'More news'
--}}
@props([
    'data' => [],
    'component' => [],
    'base' => [],
])
@if(!empty($data))
    <ul class="news-column__items">
        @foreach($data as $item)
            <li class="news-column__item">
                <a href="{{ $item['link'] }}" class="news-column__link">
                    {{ $item['title'] }}
                </a>
            </li>
        @endforeach
    </ul>

    @if($component['show_more'] ?? true)
        <div class="news-column__more">
            <a href="/{{ $base['site']['subsite-folder'] ?? '' }}{{ $component['news_route'] ?? config('base.news_listing_route') }}" class="button">{{ $component['link_text'] ?? 'More news' }}</a>
        </div>
    @endif
@endif
