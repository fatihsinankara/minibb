{{-- Tones: neutral, accent, notice, danger, success. --}}
@props(['tone' => 'neutral', 'href' => null])

@php
    $classes = [
        'inline-block whitespace-nowrap rounded px-1.5 text-xs leading-5',
        [
            'neutral' => 'bg-sunken text-muted ring-1 ring-inset ring-line',
            'accent' => 'bg-accent-soft text-accent',
            'notice' => 'bg-notice font-semibold text-on-notice',
            'danger' => 'bg-danger-soft text-danger',
            'success' => 'bg-success-soft text-success',
        ][$tone],
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class([...$classes, 'hover:underline']) }}>{{ $slot }}</a>
@else
    <span {{ $attributes->class($classes) }}>{{ $slot }}</span>
@endif
