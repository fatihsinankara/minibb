@props(['items' => []])

@if ($items)
    <nav aria-label="{{ __('ui.breadcrumbs') }}" class="border-b border-line bg-sunken px-4 py-2 text-muted">
        <ol class="flex flex-wrap items-center gap-x-1.5">
            @foreach ([[__('ui.home'), url('/')], ...$items] as [$label, $url])
                <li class="flex min-w-0 items-center gap-1.5">
                    @if ($loop->last)
                        <span aria-current="page" class="wrap-anywhere">{{ $label }}</span>
                    @else
                        <a href="{{ $url }}" class="text-accent hover:underline">{{ $label }}</a>
                        <x-tabler-chevron-right class="size-3.5 shrink-0" />
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
