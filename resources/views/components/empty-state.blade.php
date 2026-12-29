{{-- icon: a Tabler name such as "bookmark". An action can go in the slot. --}}
@props(['icon', 'title'])

<div {{ $attributes->class('px-4 py-12 text-center') }}>
    <x-dynamic-component :component="'tabler-'.$icon" class="mx-auto size-8 text-muted" />
    <p class="mt-2 font-semibold">{{ $title }}</p>
    @if ($slot->isNotEmpty())
        <div class="mt-1 text-muted">{{ $slot }}</div>
    @endif
</div>
