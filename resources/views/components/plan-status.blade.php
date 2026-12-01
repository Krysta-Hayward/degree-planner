@props(['type' => null])

<span {{ $attributes->class([
    'plan-status',
    'plan-status--' . $type => $type,
]) }}>
    {{ $slot }}
</span>