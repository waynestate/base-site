{{--
    $button => array // ['title', 'link']
    $component['buttonSize'] => string // 'large'
--}}
<ul class="grid grid-cols-1 gap-4 gap-y-2 xl:mx-0 items-start">
    @foreach($data as $button)
        <li class="block">
            @if(!empty($button['option']) && $button['option'] === 'Image')
                @include('components.buttons.image', ['button' => $button, 'class' => $allClasses])
            @elseif(!empty($button['option']) && $button['option'] != 'Default')
                @include('components.buttons.default', ['button' => $button, 'class' => $allClasses])
            @else
                @include('components.buttons.default', ['button' => $button, 'class' => $allClasses])
            @endif
        </li>
    @endforeach
</ul>
