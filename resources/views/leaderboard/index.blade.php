<x-layout :title="__('community.leaderboard')" :breadcrumbs="[[__('community.leaderboard'), null]]">
    <x-page-header :title="__('community.leaderboard')" :intro="__('community.leaderboard_intro')" />

    @if ($users->isEmpty())
        <x-empty-state icon="trophy" :title="__('community.no_leaders')" />
    @else
        <ol class="divide-y divide-line">
            @foreach ($users as $user)
                <li class="flex items-center gap-3 px-4 py-2">
                    <span class="w-6 shrink-0 text-right text-muted tabular-nums">{{ $user->rank }}</span>
                    <x-avatar :$user />
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-center gap-x-2"><x-user-link :$user class="font-semibold" /> <x-role-tag :$user /></p>
                        <p class="flex flex-wrap gap-x-3 text-xs text-muted">
                            <x-count key="forum.discussions" :value="$user->discussions_count" />
                            <x-count key="forum.comments" :value="$user->comments_count" />
                        </p>
                    </div>
                    <x-count key="community.thanks_count" :value="$user->thanks_received_count" />
                </li>
            @endforeach
        </ol>
    @endif
</x-layout>
