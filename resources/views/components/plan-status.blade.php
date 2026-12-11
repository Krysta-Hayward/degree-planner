@props([
    'type' => null,
    'as' => 'span',
])

<{{ $as }} {{ $attributes->class([
    'plan-status',
    'plan-status--' . $type => $type,
]) }}>
    {{ $slot }}
</{{ $as }}>