@if(!empty($data))
    @foreach($data as $key => $groups)
        <{{ $groupHeadingTag }}>{{ $key }}</{{ $groupHeadingTag }}>

        @if($columns === 1)
            <ul class="divide-y divide-gray-200 mb-12">
                @foreach($groups as $profile)
                    <li class="py-6 first:pt-0">
                        @include('partials.profile-row', ['profile' => $profile, 'headingLevel' => $rowHeadingLevel, 'listingFields' => $listingFields])
                    </li>
                @endforeach
            </ul>
        @else
            <ul class="grid {{ $gridCols }} gap-x-6 md:gap-x-8 gap-y-4 lg:gap-y-6 mb-12">
                @foreach($groups as $profile)
                    <li class="block">
                        @include('partials.profile', ['profile' => $profile, 'listingFields' => $listingFields])
                    </li>
                @endforeach
            </ul>
        @endif
    @endforeach
@else
    <p>No profiles found.</p>
@endif
