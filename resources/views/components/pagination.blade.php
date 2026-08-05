@if(isset($paginator) && $paginator->hasPages())
    <div class="{{ $wrapperClass ?? 'mt-3' }}">
        {{ $paginator->links($view ?? 'pagination::bootstrap-4') }}
    </div>
@endif
