@extends('layouts.' . (!empty($base['layout']) ? $base['layout'] : 'main'))

@section('content')
    @include('partials.page-title', ['title' => $base['page']['title']])
    <x-page-content :base="$base" />

    <x-contact-tables :data="$profiles ?? []" :component="['anchors' => $anchors ?? []]" />
@endsection
