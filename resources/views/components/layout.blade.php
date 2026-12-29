{{-- breadcrumbs: list of [label, url]; the last one is the current page and needs no url. --}}
@props(['title' => null, 'description' => null, 'breadcrumbs' => [], 'sidebar' => true])

<x-document :title="$title">
    <x-slot:head>
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @if ($description)
            <meta name="description" content="{{ $description }}">
        @endif
        {{ $head ?? '' }}
    </x-slot:head>

    <a href="#content" class="sr-only focus:not-sr-only focus:absolute focus:z-20 focus:bg-surface focus:px-3 focus:py-2">{{ __('ui.skip_to_content') }}</a>

    <x-site-header />

    <div class="mx-auto w-full max-w-page flex-1 bg-surface">
        <div @class(['lg:grid lg:grid-cols-[minmax(0,1fr)_258px]' => $sidebar])>
            <main id="content" class="min-w-0">
                <x-breadcrumbs :items="$breadcrumbs" />
                <x-account-banner />
                <x-flash />
                {{ $slot }}
            </main>

            @if ($sidebar)
                <x-sidebar>{{ $aside ?? '' }}</x-sidebar>
            @endif
        </div>
    </div>

    <x-site-footer />
</x-document>
