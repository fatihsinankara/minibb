<aside class="space-y-4 border-t border-line p-4 lg:border-l lg:border-t-0">
    @auth
        <div class="flex gap-3">
            <x-avatar :user="auth()->user()" size="lg" />
            <div class="min-w-0 flex-1">
                <div class="truncate font-semibold">
                    @if (Route::has('users.show'))
                        <a href="{{ route('users.show', auth()->user()) }}" class="text-accent hover:underline">{{ auth()->user()->username }}</a>
                    @else
                        {{ auth()->user()->username }}
                    @endif
                </div>
                <div class="-ml-2 mt-1 flex text-muted">
                    <x-user-icons />
                </div>
            </div>
        </div>

        @if (auth()->user()->canParticipate() && Route::has('discussions.create'))
            <x-button :href="route('discussions.create')" class="w-full">{{ __('ui.nav.new_discussion') }}</x-button>
        @endif
    @else
        <div>
            <p class="text-muted">{{ __('ui.guest_intro') }}</p>
            <div class="mt-3 grid grid-cols-2 gap-2">
                <x-button :href="route('login')">{{ __('account.login') }}</x-button>
                <x-button :href="route('register')" variant="secondary">{{ __('account.register') }}</x-button>
            </div>
        </div>
    @endauth

    <nav aria-label="{{ __('ui.your_links') }}" class="divide-y divide-line rounded border border-line empty:hidden">
        @foreach (['categories.index' => 'categories', 'discussions.index' => 'discussions', ...(auth()->check() ? ['drafts.index' => 'drafts'] : [])] as $name => $key)
            <x-route-link :$name class="block px-3 py-2 hover:bg-sunken aria-[current]:font-semibold">{{ __("ui.nav.$key") }}</x-route-link>
        @endforeach
    </nav>

    {{ $slot }}

    <x-ad-slot placement="sidebar" />
</aside>
