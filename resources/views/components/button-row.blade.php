{{--
    $button => array // ['title', 'link']
    $component['buttonSize'] => string // 'large'
--}}
<ul class="grid md:grid-cols-{{ $colCountMd }} xl:grid-cols-{{ $colCountXl }} xl:mx-0 items-start gap-x-4 gap-y-2">
    @foreach($data as $button)
        <li class="block text-center">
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
