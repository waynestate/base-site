{{--
    $item => single // ['title', 'excerpt', 'description', 'link', 'relative_url', 'filename_alt_text']
--}}
@props([
    'data' => [],
    'component' => [],
])
@foreach($data as $item)
    @include('components/promo/list-item')
@endforeach
