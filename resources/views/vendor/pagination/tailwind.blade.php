@if ($paginator->hasPages())
    @php($cell = 'h-8 min-w-8 place-items-center rounded border px-2')

    <nav aria-label="{{ __('pagination.label') }}" class="flex flex-wrap items-center gap-1 px-4 py-3">
        @if (! $paginator->onFirstPage())
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="grid {{ $cell }} border-line text-accent hover:bg-sunken">{{ __('pagination.previous') }}</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="hidden px-1 text-muted sm:inline">{{ $element }}</span>
            @else
                @foreach ($element as $page => $url)
                    @if ($page === $paginator->currentPage())
                        <span aria-current="page" class="hidden sm:grid {{ $cell }} border-accent bg-accent font-semibold text-on-accent">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" aria-label="{{ __('pagination.page', ['page' => $page]) }}" class="hidden sm:grid {{ $cell }} border-line text-accent hover:bg-sunken">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        <span class="px-2 text-muted sm:hidden">{{ __('pagination.position', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="grid {{ $cell }} border-line text-accent hover:bg-sunken">{{ __('pagination.next') }}</a>
        @endif
    </nav>
@endif
