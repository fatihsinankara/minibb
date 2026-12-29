@props(['href' => null, 'danger' => false])

@php($classes = ['block w-full px-3 py-1.5 text-left hover:bg-sunken', 'text-danger' => $danger])

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit'])->class($classes) }}>{{ $slot }}</button>
@endif
