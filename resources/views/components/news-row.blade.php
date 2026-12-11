{{--
    $news => array // [['news_id', 'slug', 'title', filename]]
    $site => array // ['subsite-folder']
    $heading => string // 'News'
    $url => string '/news.php'
    $link_text => string // 'More news'
--}}
@props([
    'data' => [],
    'component' => [],
    'base' => [],
])
@if(!empty($data))
    <ul class="grid gap-x-6 gap-y-4 md:grid-cols-2 lg:grid-cols-2 xl:grid-cols-{{ !empty($component['limit']) ? $component['limit'] : '4' }}">
        @foreach($data as $item)
            <li class="group flex items-start md:block">
                @php $titleId = 'news-' . $item['id']; @endphp
                <a class="group-hover:no-underline flex items-start md:block" href="{{ $item['link'] }}" aria-labelledby="{{ $titleId }}">
                    @image(!empty($item['featured']['url']) ? $item['featured']['url'] : config('base.meta_image'), !empty($item['featured']['url']) ? ($item['featured']['alt_text'] ?? config('base.meta_image_alt')) : config('base.meta_image_alt'), 'block lazy w-1/3 shrink-0 mr-2 mb-2 md:w-full md:mr-0 md:shrink')
                    <p id="{{ $titleId }}" class="group-hover:underline leading-snug font-bold">{{ $item['title'] }}</p>
                </a>
            </li>
        @endforeach
    </ul>
    <div class="text-center mt-6">
        <a href="/{{ $base['site']['subsite-folder'] ?? '' }}{{ $component['news_route'] ?? config('base.news_listing_route') }}" class="button">{{ $component['link_text'] ?? 'More news' }}</a>
    </div>
@endif
