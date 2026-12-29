{{-- Decorative: always shown next to the username. Sizes: sm 24, md 40, lg 64, xl 96. --}}
@props(['user', 'size' => 'md'])

@php
    $classes = 'shrink-0 rounded '.['sm' => 'size-6 text-xs', 'md' => 'size-10 text-lg', 'lg' => 'size-16 text-2xl', 'xl' => 'size-24 text-4xl'][$size];
@endphp

@if ($user->avatar_path)
    <img src="{{ Storage::disk('public')->url($user->avatar_path) }}" alt="" width="256" height="256" loading="lazy" {{ $attributes->class([$classes, 'object-cover']) }}>
@else
    <span aria-hidden="true" style="--hue: {{ crc32($user->username) % 360 }}" {{ $attributes->class([$classes, 'avatar-initial grid place-items-center font-semibold select-none']) }}>{{ Str::upper(Str::substr($user->username, 0, 1)) }}</span>
@endif
