@props(['user'])
<a href="{{ route('users.show', $user) }}" {{ $attributes->class('text-ink hover:text-accent hover:underline') }}>{{ $user->username }}</a>
