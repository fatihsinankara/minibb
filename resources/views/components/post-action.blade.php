{{-- A quiet text button in a post's action row. --}}
@props(['href' => null])

@php($classes = 'rounded px-1.5 py-1 text-xs text-muted hover:bg-sunken hover:text-ink aria-pressed:text-accent')

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit'])->class($classes) }}>{{ $slot }}</button>
@endif
