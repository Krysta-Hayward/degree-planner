@props(['items'])

<div class="pagination">
    {{ $items->links() }}
</div>