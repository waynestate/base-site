@extends('layouts.' . (!empty($base['layout']) ? $base['layout'] : 'main'))
{{-- this was deleted --}}
@section('content')
    @include('partials.page-title', ['title' => $base['page']['title']])
    <x-page-content :base="$base" />

    @if(!empty($components['catalog-1']['data']))
        <div>
            <x-catalog :data="$components['catalog-1']['data']" :component="$components['catalog-1']['component']" class="my-class" />
        </div>
    @endif
    @if(!empty($articles['data']) || !empty($events))
        <div class="row md:flex gap-4 xl:gap-8">
            @if(!empty($articles['data']))
                <div class="lg:w-1/2">
                    <h2>News</h2>
                    <x-news-column :data="$articles" :url="($base['site']['subsite-folder'] !== null ? $base['site']['subsite-folder'] : '').config('base.news_listing_route').'/'" :base="$base" />
                </div>
            @endif

            @if(!empty($events))
                <div class="lg:w-1/2">
                    <h2>Events</h2>
                    <x-events-column :data="$events" :cal_name="!empty($base['site']['events']['path']) ? $base['site']['events']['path'] : null" :base="$base" />
                </div>
            @endif
        </div>
    @endif
@endsection
