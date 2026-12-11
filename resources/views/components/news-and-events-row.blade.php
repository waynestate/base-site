@props([
    'data' => [],
    'component' => [],
    'base' => [],
])
<div class="grid-two-col-layout">
    @if(!empty($data['news']))
        <div>
            @include('partials/heading', [
                'heading' => 'News', 
                'headingClass' => 'mt-0 '.($component['headingClass'] ?? ''), 
                'headingLevel' => $component['headingLevel'] ?? 'h2',
            ])
            <x-news-column :data="$data['news']" :component="$component" :base="$base" />
        </div>
    @endif
    @if(!empty($data['events']))
        <div>
            @include('partials/heading', [
                'heading' => 'Events', 
                'headingClass' => 'mt-0 '.($component['headingClass'] ?? ''), 
                'headingLevel' => $component['headingLevel'] ?? 'h2',
            ])
            <x-events-column :data="$data['events']" :component="$component" :base="$base" />
        </div>
    @endif
</div>
