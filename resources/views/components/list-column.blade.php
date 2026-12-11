{{--
    modular-list-column-1 {
        "id":000000,
        "heading":"List",
        "config":"page_id|limit:6",
        "classes":"" // "list-dark" or "list-featured", add "list-none" for no bullets
    }

    $data => array [
        ['title', 'link']
    ]
    $component => array [
        "filename" => "list-column"
        "id" => 1234
    ]
--}}
@include('components/list', ['data' => $data, 'component' => $component])
