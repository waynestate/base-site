<div class="content list-component {{ $gridClass }}">
    @foreach($lists as $group)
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
