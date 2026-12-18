{{--
    $data => array // associative array of ['Group Name' => [profiles...]]
    $component => array // ['columns', 'listing_fields', 'heading', 'headingLevel']
--}}
@php
    $component = $component ?? [];
    $rawColumns = $component['columns'] ?? config('base.profile.columns', 4);
    $columns = (is_numeric($rawColumns) && (int) $rawColumns >= 1 && (int) $rawColumns <= 4) ? (int) $rawColumns : 4;
    $gridCols = match($columns) {
        2 => 'grid-cols-2',
        3 => 'grid-cols-2 md:grid-cols-3',
        default => 'grid-cols-2 md:grid-cols-3 xl:grid-cols-4',
    };
    $listingFields = $component['listing_fields'] ?? config('base.profile.listing_fields');
    $parentHeading = !empty($component['heading']) ? strtolower($component['headingLevel'] ?? 'h2') : null;
    $groupHeadingTag = match($parentHeading) {
        'h2' => 'h3',
        'h3', 'h4' => 'h4',
        default => 'h2',
    };
    $rowHeadingLevel = match($groupHeadingTag) {
        'h2' => 'h3',
        default => 'h4',
    };
@endphp

@if(!empty($data))
    @foreach($data as $key => $groups)
        <{{ $groupHeadingTag }}>{{ $key }}</{{ $groupHeadingTag }}>

        @if($columns === 1)
            <ul class="divide-y divide-gray-200 mb-12">
                @foreach($groups as $profile)
                    <li class="py-6 first:pt-0">
                        @include('components.profile-row', ['profile' => $profile, 'headingLevel' => $rowHeadingLevel, 'listingFields' => $listingFields])
                    </li>
                @endforeach
            </ul>
        @else
            <ul class="grid {{ $gridCols }} gap-x-6 md:gap-x-8 gap-y-4 lg:gap-y-6 mb-12">
                @foreach($groups as $profile)
                    <li class="block">
                        @include('components.profile', ['profile' => $profile, 'listingFields' => $listingFields])
                    </li>
                @endforeach
            </ul>
        @endif
    @endforeach
@else
    <p>No profiles found.</p>
@endif
