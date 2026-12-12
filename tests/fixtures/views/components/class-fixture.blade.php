{{-- A component with a class: $summary comes from ClassFixture, $data, $component and $base are passed in as always. --}}
<p class="class">{{ $component['filename'] }}: {{ $summary }}, {{ count($data) }} in data, site {{ $base['site']['id'] ?? 'none' }}</p>
