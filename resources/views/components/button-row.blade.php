{{--
    $button => array // ['title', 'link']
    $component['buttonSize'] => string // 'large'
--}}
@props([
    'data' => [],
    'component' => [],
])

@php
    $colCountMd = !empty($component['columns']) && count($data) > 1 ? count($data) % 2 == 0 ? '2' : '3' : '';
    $colCountXl = !empty($component['columns']) ? $component['columns'] : '3';

    // Determine all classes needed for each button and smoosh them into one variable
    $allClasses = [];
    $buttonMap = [
        'green' => '--green',
        'green-gradient' => '--green-gradient',
        'gold' => '--gold',
        'gold-gradient' => '--gold-gradient',
        'image' => '--image'
    ];
    $buttonClass = '';
    foreach ($data as $key => $button) {
        foreach ($buttonMap as $mapType => $mapClass) {
            $buttonOption = $component['option'] ?? $button['option'] ?? '';

            if (preg_match('/\b' . preg_quote(Str::slug($mapType), '/') . '\b/i', Str::slug($buttonOption))) {
                $buttonClass = 'button'.$mapClass;
            }
        }
    }
    if(!empty($buttonClass)) {
        array_push($allClasses, $buttonClass);
    }
    $sizeClass = !empty($component['buttonSize']) ? 'button--'.$component['buttonSize'] : '';
    if(!empty($sizeClass)) {
        array_push($allClasses, $sizeClass);
    }
    $widthClass = !empty($component['columns']) && $component['columns'] === 1 ? '' : 'w-full';
    if(!empty($widthClass)) {
        array_push($allClasses, $widthClass);
    }
    $allClasses = implode(' ', $allClasses);
@endphp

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
