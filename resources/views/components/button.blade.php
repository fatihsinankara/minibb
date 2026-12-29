@props(['variant' => 'primary', 'size' => 'md', 'href' => null])

@php
    $classes = [
        'inline-flex items-center justify-center gap-1.5 rounded border font-semibold disabled:cursor-not-allowed disabled:opacity-60',
        ['md' => 'min-h-9 px-3.5 py-1.5', 'sm' => 'min-h-7 px-2.5 py-0.5 text-xs'][$size],
        [
            'primary' => 'border-accent bg-accent text-on-accent hover:border-accent-strong hover:bg-accent-strong',
            'secondary' => 'border-line-strong bg-surface text-ink hover:bg-sunken',
            'danger' => 'border-danger bg-surface text-danger hover:bg-danger-soft',
            'quiet' => 'border-transparent text-muted hover:bg-sunken hover:text-ink',
        ][$variant],
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit'])->class($classes) }}>{{ $slot }}</button>
@endif
