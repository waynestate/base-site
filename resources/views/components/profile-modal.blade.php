@php
    $modal_fields = (array) ($modal_fields ?? config('base.profile.modal_fields', []));
    $formatted_fields = array_merge(
        ['Email', 'Fax', 'Youtube Videos'],
        (array) config('base.profile.url_fields', ['Website']),
        (array) config('base.profile.file_fields', ['Curriculum Vitae', 'Syllabi'])
    );
@endphp
<dialog class="profile-modal" id="{{ $profileModalId }}" aria-label="{{ $profile['full_name'] }}">
    <form method="dialog">
        <button type="submit" autofocus>X</button>
    </form>

    <div class="content p-4">
        @if(!empty($profile['data']['Picture']['url']))
            <img src="{{ $profile['data']['Picture']['url'] }}" alt="{{ $base['page']['title'] }}" class="sm:h-64 lg:h-auto mx-auto lg:mx-0 block mb-4">
        @else
            <img src="/_resources/images/no-photo.svg" alt="{{ $base['page']['title'] }}" class="sm:h-64 lg:h-auto block mx-auto lg:mx-0 mb-4">
        @endif

        @foreach($profile['data'] as $field=>$data)
            @if(in_array($field, $modal_fields))
                <h2>{{ $field }}</h2>

                @if(in_array($field, $formatted_fields) || (is_array($data) && isset($data['url'])))
                    @include('components.profile-field', ['field' => $field, 'data' => $data])
                @elseif(is_array($data))
                    @foreach($data as $value)
                        {!! $value !!}
                    @endforeach
                @else
                    {!! $data !!}
                @endif
            @endif
        @endforeach
    </div>
</dialog>
