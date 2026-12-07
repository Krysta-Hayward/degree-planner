@props([
    'item' => null,
    'indexRoute',
    'createLabel' => 'Create',
    'updateLabel' => 'Update',
])

<div class="form-actions">
    <button type="submit" class="button-links-primary">
        {{ $item ? $updateLabel : $createLabel }}
    </button>

    <a href="{{ $indexRoute }}" class="button-links-danger">
        Cancel
    </a>
</div>
