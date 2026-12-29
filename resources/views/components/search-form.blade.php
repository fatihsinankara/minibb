@props(['id' => 'search'])

@if (Route::has('search'))
    <form action="{{ route('search') }}" role="search" {{ $attributes->class('relative') }}>
        <label for="{{ $id }}" class="sr-only">{{ __('ui.search') }}</label>
        <x-tabler-search class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted" />
        <input id="{{ $id }}" type="search" name="q" value="{{ request()->routeIs('search') ? request()->string('q') : '' }}" placeholder="{{ __('ui.search_placeholder') }}"
            class="h-9 w-full rounded-full border border-line-strong bg-surface pl-8 pr-3 text-base text-ink placeholder:text-muted sm:text-sm md:h-8 md:border-transparent">
    </form>
@endif
