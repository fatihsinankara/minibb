{{-- A native <details> menu, so it opens without JavaScript. Items: <x-dropdown-item>. --}}
@props(['label' => __('ui.more')])

<details x-data @click.outside="$el.open = false" @keydown.escape="$el.open = false; $refs.trigger.focus()" {{ $attributes->class('relative inline-block') }}>
    <summary x-ref="trigger" aria-label="{{ $label }}" class="inline-flex min-h-7 items-center rounded px-1.5 text-muted hover:bg-sunken hover:text-ink">
        {{ $trigger ?? '' }}
        @empty($trigger)
            <x-tabler-dots class="size-5" />
        @endempty
    </summary>
    <div class="absolute right-0 z-10 mt-1 min-w-44 rounded border border-line-strong bg-surface py-1 text-ink">
        {{ $slot }}
    </div>
</details>
