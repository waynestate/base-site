@props([
    'data' => [],
    'component' => [],
])
<p class="folder">{{ $component['filename'] }}: {{ count($data) }} items</p>
