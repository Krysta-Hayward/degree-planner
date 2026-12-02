@props([
    'title',
    'description' => null,
    'count' => null,
    'countLabel' => null,
    'counts' => [],
    'createUrl' => null,
    'createLabel' => null,
])

<h1>{{ $title }}</h1>

@if ($description)
    <p>{{ $description }}</p>
@endif

@if ($count !== null || count($counts) || $createUrl)
    <div class="admin-page-header-actions">
        @if ($count !== null)
            <p>
                <strong>{{ $countLabel }}:</strong> {{ $count }}
            </p>
        @endif

        @foreach ($counts as $item)
            <p>
                <strong>{{ $item['label'] }}:</strong> {{ $item['value'] }}
            </p>
        @endforeach

        @if ($createUrl)
            <a href="{{ $createUrl }}" class="button-links-primary">
                {{ $createLabel }}
            </a>
        @endif
    </div>
@endif
