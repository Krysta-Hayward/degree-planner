@props([
    'field' => null,
])

@unless ($field)
    @if (session('success') || session('status'))
        <div class="{{ session('success') ? 'alert-success' : 'notice' }}" role="status">
            {{ session('success') ?? session('status') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert-error" role="alert">
            {{ session('error') }}
        </div>
    @endif
@endunless

@if ($field && $errors->has($field))
    <p class="alert-error" role="alert">
        {{ $errors->first($field) }}
    </p>
@elseif (!$field && $errors->any())
    <p class="error" role="alert">
        {{ $errors->first() }}
    </p>
@endif