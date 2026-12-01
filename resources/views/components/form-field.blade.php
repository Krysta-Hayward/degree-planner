@props([
    'name',
    'label',
])

<div class="form-group">
    <label for="{{ $name }}">{{ $label }}</label>

    {{ $slot }}

    @error($name)
        <p class="alert-error">{{ $message }}</p>
    @enderror
</div>
