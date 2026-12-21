@php
    $data = $data ?? null;
    $tag = $tag ?? null;
    $class = $class ?? null;
    $link = $link ?? true;
    $urlFields = config('base.profile.url_fields', ['Website']);
    $fileFields = config('base.profile.file_fields', ['Curriculum Vitae', 'Syllabi']);

    if ($field === 'Youtube Videos') {
        $values = is_array($data) ? $data : [$data];
    } elseif (in_array($field, $fileFields) || (is_array($data) && isset($data['url']))) {
        $values = isset($data['url']) ? [$data] : (is_array($data) ? $data : []);
    } elseif (is_array($data)) {
        $values = $data;
    } else {
        $values = [$data];
    }

    $values = array_filter($values);
@endphp
@foreach ($values as $value)
    @if ($field === 'Youtube Videos')
        <div class="{{ !empty($class) ? $class : 'pb-4' }}">
            @if ($link && !empty($value['link']))
                <a href="{{ html_entity_decode($value['link']) }}">@image('//i.wayne.edu/youtube/' . $value['youtube_id'], $value['filename_alt_text'], 'lazy')</a>
            @else
                @image('//i.wayne.edu/youtube/' . $value['youtube_id'], $value['filename_alt_text'], 'lazy')
            @endif
        </div>
    @else
        @if (!empty($tag))
            <{{ $tag }}{!! !empty($class) ? ' class="' . $class . '"' : '' !!}>
        @endif
        @if (in_array($field, $fileFields) || (is_array($value) && isset($value['url'])))
            @if ($link && !empty($value['url']))
                <a href="{{ html_entity_decode($value['url']) }}">{{ $field }}</a>@else{{ $field }}
            @endif
        @elseif($field === 'Email')
            @if ($link)
                <a href="mailto:{{ $value }}">{{ $value }}</a>@else{{ $value }}
            @endif
        @elseif($field === 'Fax')
            {!! strip_tags($value) !!} (fax)
        @elseif(in_array($field, $urlFields))
            @php $url = html_entity_decode($value); @endphp
            @if ($link)
                <a href="{{ $url }}">{{ $url }}</a>@else{{ $url }}
            @endif
        @else{!! strip_tags($value, '<br>') !!}
        @endif
        @if (!empty($tag))
            </{{ $tag }}>
        @endif
    @endif
@endforeach
