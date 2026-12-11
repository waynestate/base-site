{{--
    Shared markup for list-row and list-column
    $data => array [
        ['title', 'link']
    ]
    $component => array [
        "filename" => "list-row" or "list-column"
        "id" => 1234
    ]
    $columns => int // 1, 2 or 3, optional. Items are split into this many separate lists
--}}
@php
    $featured = \Illuminate\Support\Str::contains($component['componentClass'] ?? '', 'list-featured');
    $columns = $columns ?? 1;
    $perColumn = max(1, ceil(count($data) / $columns));
    $gridClass = '';
    if ($columns == 2) {
        $gridClass = 'grid gap-x-12 md:grid-cols-2';
    } elseif ($columns == 3) {
        $gridClass = 'grid gap-x-12 md:grid-cols-3';
    }
@endphp

<div class="content list-component {{ $gridClass }}">
    @foreach(array_chunk($data, $perColumn) as $group)
        <ul class="mb-0 {{ $featured ? 'ml-5' : '' }}">
            @foreach($group as $item)
                @if(!empty($item['title']))
                    <li>
                        @if(!empty($item['link']))
                            <a href="{{ $item['link'] }}">{{ $item['title'] }}</a>
                        @else
                            {{ $item['title'] }}
                        @endif
                    </li>
                @endif
            @endforeach
        </ul>
    @endforeach
</div>
