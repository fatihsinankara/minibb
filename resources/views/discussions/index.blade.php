<x-layout :description="__('forum.all_discussions')">
    <x-page-header :title="__('forum.all_discussions')">
        @auth
            <form method="POST" action="{{ route('discussions.read-all') }}">
                @csrf
                <x-button variant="quiet" size="sm">{{ __('forum.mark_all_read') }}</x-button>
            </form>
        @endauth
        @can('create', App\Models\Discussion::class)
            <x-button :href="route('discussions.create')" size="sm" class="lg:hidden">{{ __('forum.new_discussion') }}</x-button>
        @endcan
    </x-page-header>

    <x-discussion-list :$discussions>
        <x-empty-state icon="message" :title="__('forum.no_discussions')">{{ __('forum.no_discussions_hint') }}</x-empty-state>
    </x-discussion-list>
</x-layout>
