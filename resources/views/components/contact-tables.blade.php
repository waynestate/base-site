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
                                    @include('partials.profile-field', ['field' => $field, 'data' => $profile['data'][$field]])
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
