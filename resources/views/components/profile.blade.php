{{-- Frame of the three profile pages. --}}
@props(['user', 'title' => null])

<x-layout :title="$title ? $user->username.': '.$title : $user->username" :breadcrumbs="$title ? [[$user->username, route('users.show', $user)], [$title, null]] : [[$user->username, null]]">
    <div class="flex flex-wrap items-center gap-4 px-4 py-4">
        <x-avatar :$user size="lg" />
        <div class="min-w-0 flex-1 basis-40">
            <h1 class="flex flex-wrap items-center gap-2 text-lg font-semibold wrap-anywhere">{{ $user->username }} <x-role-tag :$user /></h1>
            @if ($user->bio)
                <p class="whitespace-pre-line wrap-anywhere">{{ $user->bio }}</p>
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            @if (auth()->user()?->can('create', App\Models\Conversation::class) && ! auth()->user()->is($user) && ! $user->isBanned())
                <x-button :href="route('conversations.create', ['alici' => $user->username])" variant="secondary" size="sm">{{ __('forum.profile.message') }}</x-button>
            @endif
            @can('staff', App\Models\User::class)
                <x-button :href="route('admin.users.edit', $user)" variant="secondary" size="sm">{{ __('forum.manage') }}</x-button>
            @endcan
        </div>
    </div>

    <nav aria-label="{{ __('forum.profile_of', ['user' => $user->username]) }}" class="flex gap-5 border-b border-line px-4">
        @foreach (['users.show' => 'overview', 'users.discussions' => 'discussions', 'users.comments' => 'comments'] as $name => $key)
            <x-route-link :$name :params="$user" class="-mb-px border-b-2 border-transparent py-2 text-muted hover:text-ink aria-[current]:border-accent aria-[current]:text-ink">{{ __("forum.profile.$key") }}</x-route-link>
        @endforeach
    </nav>

    {{ $slot }}

    <x-slot:aside>
        <section>
            <h2 class="mb-1 font-semibold">{{ __('forum.profile.facts') }}</h2>
            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 [&_dd]:text-right [&_dt]:text-muted">
                <dt>{{ __('forum.profile.discussions') }}</dt>
                <dd>{{ Number::format($user->discussions_count, locale: app()->getLocale()) }}</dd>
                <dt>{{ __('forum.profile.comments') }}</dt>
                <dd>{{ Number::format($user->comments_count, locale: app()->getLocale()) }}</dd>
                <dt>{{ __('forum.profile.thanks') }}</dt>
                <dd>{{ Number::format($user->thanks_received_count, locale: app()->getLocale()) }}</dd>
                <dt>{{ __('forum.profile.joined') }}</dt>
                <dd><x-time :at="$user->created_at" /></dd>
                @if ($user->last_active_at)
                    <dt>{{ __('forum.profile.last_seen') }}</dt>
                    <dd><x-time :at="$user->last_active_at" /></dd>
                @endif
            </dl>
        </section>
    </x-slot:aside>
</x-layout>
