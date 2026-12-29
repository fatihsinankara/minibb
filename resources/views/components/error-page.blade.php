{{-- Must work without a session or a database: no layout, no auth. --}}
@props(['code'])

@php([$title, $text] = __("ui.errors.$code"))

<x-document :$title>
    <header class="bg-header text-on-header">
        <div class="mx-auto flex h-11 max-w-page items-center justify-between px-4">
            <a href="{{ url('/') }}" class="text-lg font-bold">{{ config('app.name') }}</a>
        </div>
    </header>
    <main class="mx-auto w-full max-w-page flex-1 bg-surface px-4 py-12">
        <p class="text-muted">{{ $code }}</p>
        <h1 class="mt-1 text-xl font-semibold">{{ $title }}</h1>
        <p class="mt-2 max-w-prose">{{ $text }}</p>
        @if ($code !== 503)
            <x-button :href="url('/')" class="mt-5">{{ __('ui.errors.home') }}</x-button>
        @endif
    </main>
</x-document>
