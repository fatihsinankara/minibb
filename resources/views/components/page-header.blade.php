{{-- The page's h1. Buttons go in the slot. --}}
@props(['title', 'intro' => null])

<div {{ $attributes->class('flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b border-line px-4 py-3') }}>
    <div class="min-w-0">
        <h1 class="text-lg font-semibold leading-snug wrap-anywhere">{{ $title }}</h1>
        @if ($intro)
            <p class="text-muted">{{ $intro }}</p>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
