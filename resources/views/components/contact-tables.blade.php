{{--
    $data => array // associative array of ['Group Name' => [profiles...]]
    $component => array // ['table_fields', 'table_name_link', 'anchors', 'toc_id', 'heading', 'headingLevel']
--}}
@php
    $component = $component ?? [];
    $tableFields = $component['table_fields'] ?? config('base.profile.table_fields');
    $tableNameLink = $component['table_name_link'] ?? config('base.profile.table_name_link');
    $anchors = $component['anchors'] ?? [];
    $tocId = $component['toc_id'] ?? 'directory-contents';
    $parentHeading = !empty($component['heading']) ? strtolower($component['headingLevel'] ?? 'h2') : null;
    $groupHeadingTag = match($parentHeading) {
        'h2' => 'h3',
        'h3', 'h4' => 'h4',
        default => 'h2',
    };
@endphp

<a id="{{ $tocId }}"></a>

@if(!empty($anchors))
    <{{ $groupHeadingTag }}>Table of contents</{{ $groupHeadingTag }}>
    <div class="mb-8">
        <ul class="table-of-contents">
            @foreach($anchors as $group => $anchor)
                <li class="list-none"><a href="#{{ $anchor }}" class="underline hover:no-underline">{{ $group }}</a></li>
            @endforeach
        </ul>
    </div>
@endif

<div class="content">
    @if(!empty($data))
        @foreach($data as $group => $profile_list)
            <{{ $groupHeadingTag }}@if(!empty($anchors[$group])) id="{{ $anchors[$group] }}"@endif>{{ $group }}</{{ $groupHeadingTag }}>
            <table class="table-stack md:table-fixed w-full">
                <thead>
                <tr>
                    <th class="w-48">Name</th>
                    @foreach($tableFields as $field)
                        <th{!! !$loop->first ? ' class="w-40"' : '' !!}>{{ $field }}</th>
                    @endforeach
                </tr>
                </thead>
                <tbody>
                @foreach($profile_list as $profile)
                    <tr>
                        <td>
                            @if($tableNameLink === 'profile' && !empty($profile['link']))
                                <a href="{{ $profile['link'] }}">{{ $profile['full_name'] }}</a>
                            @elseif($tableNameLink !== 'none' && !empty($profile['data']['Email']))
                                <a href="mailto:{{ $profile['data']['Email'] }}">{{ $profile['full_name'] }}</a>
                            @else
                                {{ $profile['full_name'] }}
                            @endif
                        </td>
                        @foreach($tableFields as $field)
                            <td>
                                @if(!empty($profile['data'][$field]))
                                    @include('components.profile-field', ['field' => $field, 'data' => $profile['data'][$field]])
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
            <div class="row column text-right">
                <a href="#{{ $tocId }}">Back to top</a>
            </div>
        @endforeach
    @endif
</div>
