<!DOCTYPE html>
<html class="bg-white antialiased" lang="en">
<head>
    @include('layouts.partials.meta')

    <title>{{ $base['meta']['title'] ?? 'Wayne State University' }}</title>

    <link rel="icon" type="image/x-icon" href="https://wayne.edu/favicon.ico">
    @vite(array_filter(['resources/scss/main.scss', $base['site_css'] ?? null, 'resources/js/main.js', $base['site_js'] ?? null]))

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">

    @if(!empty($base['page']['canonical']))<link rel="canonical" href="{{ $base['page']['canonical'] }}">@endif

    @include('layouts.partials.gtm-head')

    @yield('head')
</head>
<body class="font-sans font-normal text-black leading-normal text-base">

@include('layouts.partials.gtm-body')
@include('layouts.partials.skip')

<header>
    @if($base['show_header'])
        @include('layouts.partials.header')
    @endif

    @if(!empty($base['site']))
        @include('layouts.partials.nav-top', [
            'site' => $base['site'],
            'top_menu_output' => $base['top_menu_output'],
            'surtitle' => $base['surtitle'],
            'surtitle_url' => $base['surtitle_url'],
            'hasSurtitle' => $base['hasSurtitle'],
        ])
    @endif

    @if(!empty($base['flag']))
        @include('layouts.partials.flag', ['flag' => $base['flag'], 'class' => 'flag--mt'])
    @endif
</header>

<div id="panel" @class(['site-theme', $base['layout_config']['page_class'] ?? ''])>
    @yield('top')

    @if(!empty($base['hero']) && (!empty($base['hero']['component']['heroPlacement']) && $base['hero']['component']['heroPlacement'] != 'contained'))
        <x-hero :hero="$base['hero']" :base="$base" />

        @yield('under-hero')
    @endif

    <div class="layout mb-8 {{ (in_array($base['page']['controller'], config('base.full_width_controllers'))) ? 'layout--full-width' : 'layout--left-menu  max-w-[75em] mx-auto mt:flex' }}">
        @include('layouts.partials.nav-left')

        <main class="content-area mx-auto w-full {{ $base['show_site_menu'] === true ? 'max-w-[900px]' : 'max-w-[75rem]' }} {{ (in_array($base['page']['controller'], config('base.full_width_controllers'))) ? ' max-w-full' : '' }}" tabindex="-1">

            @if(!empty($base['hero']) && (!empty($base['hero']['component']['heroPlacement']) && $base['hero']['component']['heroPlacement'] === 'contained'))
                @if(($base['hero']['component']['heroLayout'] ?? '') === 'carousel')
                    @include('components.hero-carousel', ['hero' => $base['hero'], 'class' => 'hero--contained'])
                @else
                    <x-hero :hero="$base['hero']" class="hero--contained" :base="$base" />
                @endif
            @endif

            @include('layouts.partials.breadcrumbs', ['breadcrumbs' => $base['breadcrumbs'] ?? ''])

            <div id="content" tabindex="-1">
                <div class="px-container">
                    @yield('content')
                </div>

                @include('partials.component-loop')
            </div>
        </main>
    </div>

    @yield('bottom')
</div>

<footer>
    @if(!empty($base['social']))
        @include('layouts.partials.footer-social', ['social' => $base['social']])
    @endif

    @if(!empty($base['contact']))
        @include('layouts.partials.footer-contact', ['contact' => $base['contact']])
    @endif

    @include('layouts.partials.footer')
</footer>

@if(using_styleguide() && config('app.name') === 'base' && !empty($base['styleguide_sites']))
    @include('components.styleguide-toolbar')
@endif
</body>
</html>
