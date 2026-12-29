<x-profile :$user>
    <section>
        <div class="flex items-baseline justify-between gap-3 bg-sunken px-4 py-2">
            <h2 class="font-semibold">{{ __('forum.profile.discussions') }}</h2>
            @if ($discussions->isNotEmpty())
                <a href="{{ route('users.discussions', $user) }}" class="text-xs text-accent hover:underline">{{ __('forum.profile.all_discussions') }}</a>
            @endif
        </div>
        <x-discussion-list :$discussions>
            <p class="px-4 py-6 text-muted">{{ __('forum.profile.no_discussions') }}</p>
        </x-discussion-list>
    </section>
    <section class="border-t border-line">
        <div class="flex items-baseline justify-between gap-3 bg-sunken px-4 py-2">
            <h2 class="font-semibold">{{ __('forum.profile.comments') }}</h2>
            @if ($comments->isNotEmpty())
                <a href="{{ route('users.comments', $user) }}" class="text-xs text-accent hover:underline">{{ __('forum.profile.all_comments') }}</a>
            @endif
        </div>
        @if ($comments->isEmpty())
            <p class="px-4 py-6 text-muted">{{ __('forum.profile.no_comments') }}</p>
        @else
            <x-comment-list :$comments />
        @endif
    </section>
</x-profile>
