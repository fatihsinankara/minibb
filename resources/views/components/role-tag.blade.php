{{-- Shown for staff and banned members, nothing for everyone else. --}}
@props(['user'])

@if ($user->isBanned())
    <x-tag tone="danger" {{ $attributes }}>{{ __('ui.banned') }}</x-tag>
@elseif ($user->isStaff())
    <x-tag tone="accent" {{ $attributes }}>{{ $user->role->label() }}</x-tag>
@endif
