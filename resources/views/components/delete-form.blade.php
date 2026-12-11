@props([
    'action',
    'message' => 'Are you sure you want to delete this item?',
    'title' => 'Confirm Delete',
    'button' => 'Delete',
])

<form method="POST" action="{{ $action }}" data-confirm="{{ $message }}" data-confirm-title="{{ $title }}"
    data-confirm-button="{{ $button }}">

    @csrf
    @method('DELETE')

    <button type="submit" class="button-links-danger">
        {{ $button }}
    </button>
</form>
