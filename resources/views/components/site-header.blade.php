@php
    $links = [
        'discussions.index' => __('ui.nav.discussions'),
        'categories.index' => __('ui.nav.categories'),
        'leaderboard' => __('ui.nav.leaderboard'),
    ];

    if (auth()->user()?->isStaff()) {
        $links['admin.dashboard'] = __('ui.nav.admin');
    }
@endphp

<header class="bg-header text-on-header">
    <div class="relative mx-auto flex h-11 max-w-page items-center gap-1 px-4">
        <a href="{{ url('/') }}" class="mr-3 text-lg font-bold">{{ config('app.name') }}</a>

        <nav aria-label="{{ __('ui.main_navigation') }}" class="hidden h-full md:flex">
            @foreach ($links as $name => $label)
                <x-route-link :$name class="flex items-center px-3 hover:bg-header-strong aria-[current]:bg-header-strong">{{ $label }}</x-route-link>
            @endforeach
        </nav>

        <div class="ml-auto flex items-center gap-1">
            <x-search-form class="mr-1 hidden w-56 md:block" />

            @auth
                <span class="flex lg:hidden">
                    <x-user-icons :only="['notifications.index', 'conversations.index']" />
                </span>
            @else
                <a href="{{ route('login') }}" class="rounded px-2 py-1 hover:bg-header-strong">{{ __('account.login') }}</a>
                <a href="{{ route('register') }}" class="hidden rounded px-2 py-1 hover:bg-header-strong sm:block">{{ __('account.register') }}</a>
            @endauth

            <button type="button" data-theme-toggle class="grid size-9 place-items-center rounded hover:bg-header-strong" aria-label="{{ __('ui.toggle_theme') }}" title="{{ __('ui.toggle_theme') }}">
                <x-tabler-moon class="size-5 dark:hidden" />
                <x-tabler-sun class="hidden size-5 dark:block" />
            </button>

            <details class="group md:hidden">
                <summary class="grid size-9 place-items-center rounded hover:bg-header-strong" aria-label="{{ __('ui.menu') }}">
                    <x-tabler-menu-2 class="size-5 group-open:hidden" />
                    <x-tabler-x class="hidden size-5 group-open:block" />
                </summary>
                <div class="absolute inset-x-0 top-11 z-10 border-b border-line bg-surface p-4 text-ink">
                    <x-search-form id="search-mobile" />
                    <nav aria-label="{{ __('ui.main_navigation') }}" class="mt-3 divide-y divide-line">
                        @foreach ($links as $name => $label)
                            <x-route-link :$name class="block py-2.5 aria-[current]:font-semibold">{{ $label }}</x-route-link>
                        @endforeach
                        @auth
                            <x-route-link name="drafts.index" class="block py-2.5">{{ __('ui.nav.drafts') }}</x-route-link>
                            <x-route-link name="bookmarks.index" class="block py-2.5">{{ __('ui.nav.bookmarks') }}</x-route-link>
                            <x-route-link name="account.edit" class="block py-2.5">{{ __('ui.nav.settings') }}</x-route-link>
                        @else
                            <x-route-link name="register" class="block py-2.5">{{ __('account.register') }}</x-route-link>
                        @endauth
                    </nav>
                    @if (auth()->user()?->canParticipate() && Route::has('discussions.create'))
                        <x-button :href="route('discussions.create')" class="mt-3 w-full">{{ __('ui.nav.new_discussion') }}</x-button>
                    @endif
                </div>
            </details>
        </div>
    </div>
</header>
