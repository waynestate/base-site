{{--
    $item => single // ['title', 'excerpt', 'description', 'link', 'relative_url', 'filename_alt_text']
--}}
@foreach($data as $item)
    @include('partials/promo/list-item')
@endforeach
