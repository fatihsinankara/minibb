@props(['title', 'intro' => null])

<x-layout :$title :breadcrumbs="[[$title, null]]" :sidebar="false">
    <div class="mx-auto max-w-sm px-4 py-8">
        <h1 class="text-xl font-semibold">{{ $title }}</h1>
        @if ($intro)
            <p class="mt-1 text-muted wrap-anywhere">{{ $intro }}</p>
        @endif
        <div class="mt-5">{{ $slot }}</div>
    </div>
</x-layout>
