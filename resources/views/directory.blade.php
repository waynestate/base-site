@extends('layouts.' . (!empty($base['layout']) ? $base['layout'] : 'main'))

@section('content')
    @include('partials.page-title', ['title' => $base['page']['title']])
    @include('components.page-content')
    
    @include('components.directory', ['data' => $profiles ?? [], 'component' => []])
@endsection
