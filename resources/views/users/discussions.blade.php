<x-profile :$user :title="__('forum.profile.discussions')">
    <x-discussion-list :$discussions>
        <p class="px-4 py-6 text-muted">{{ __('forum.profile.no_discussions') }}</p>
    </x-discussion-list>
</x-profile>
