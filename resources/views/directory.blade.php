@extends('layouts.' . (!empty($base['layout']) ? $base['layout'] : 'main'))

@section('content')
    @include('partials.page-title', ['title' => $base['page']['title']])
    <x-page-content :base="$base" />
    
    <x-directory :data="$profiles ?? []" />
@endsection
