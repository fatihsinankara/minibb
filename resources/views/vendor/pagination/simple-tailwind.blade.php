@if ($paginator->hasPages())
    <nav aria-label="{{ __('pagination.label') }}" class="flex gap-2 px-4 py-3">
        @if (! $paginator->onFirstPage())
            <x-button :href="$paginator->previousPageUrl()" variant="secondary" size="sm" rel="prev">{{ __('pagination.previous') }}</x-button>
        @endif
        @if ($paginator->hasMorePages())
            <x-button :href="$paginator->nextPageUrl()" variant="secondary" size="sm" rel="next">{{ __('pagination.next') }}</x-button>
        @endif
    </nav>
@endif
