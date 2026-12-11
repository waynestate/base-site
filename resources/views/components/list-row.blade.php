{{--
    modular-list-row-1 {
        "id":000000,
        "heading":"List",
        "config":"page_id|limit:6",
        "classes":"", // "list-dark" or "list-featured", add "list-none" for no bullets
        "columns":3 // 2 or 3
    }

    $data => array [
        ['title', 'link']
    ]
    $component => array [
        "filename" => "list-row"
        "id" => 1234
    ]
--}}
@include('components/list', ['data' => $data, 'component' => $component, 'columns' => !empty($component['columns']) && $component['columns'] == 3 ? 3 : 2])
