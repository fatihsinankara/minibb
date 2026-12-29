{{-- Relative for a month, then the date. The full date is in the title. --}}
@props(['at'])

@php($local = $at->copy()->timezone(config('app.timezone')))

<time datetime="{{ $at->toIso8601String() }}" title="{{ $local->isoFormat('D MMMM YYYY dddd, HH:mm') }}" {{ $attributes->class('whitespace-nowrap') }}>{{ $at->gt(now()->subMonth()) ? $local->diffForHumans(['options' => \Carbon\Carbon::JUST_NOW]) : $local->isoFormat('D MMM YYYY') }}</time>
