@props([
    'name',
    'label',
])

<div class="form-group">
    <label for="{{ $name }}">{{ $label }}</label>

    {{ $slot }}

    <x-alert-messages field="{{ $name }}" />
</div>
