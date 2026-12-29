{{-- A link that is left out while its route does not exist. --}}
@props(['name', 'params' => []])

@if (Route::has($name))
    <a href="{{ route($name, $params) }}" @if (request()->routeIs($name)) aria-current="page" @endif {{ $attributes }}>{{ $slot }}</a>
@endif
