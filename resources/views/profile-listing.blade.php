@extends('layouts.' . (!empty($base['layout']) ? $base['layout'] : 'main'))

@section('content')
    @include('partials.page-title', ['title' => $base['page']['title']])
    @include('components.page-content')

    @if($hide_filtering == false)
        <form name="departments" method="get" class="filter formy mb-6">
            <label for="filter-group" class="text-black block mb-2">View by department:</label>
            <select name="group" id="filter-group">
                @foreach($dropdown_groups as $key=>$value)
                    <option value="{{ $key }}"@if($key == $selected_group) selected="selected"@endif>{{ $value }}</option>
                @endforeach
            </select>
            <input type="submit" value="Filter" class="postfix button" />
        </form>
    @endif

    @include('components.profile-listing', ['data' => $profiles ?? [], 'component' => []])
@endsection
