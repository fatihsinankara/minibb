<x-layout :title="__('community.search')" :breadcrumbs="[[__('community.search'), null]]">
    <x-page-header :title="__('community.search')" />

    <form action="{{ route('search') }}" role="search" class="flex items-start gap-2 px-4 pt-4">
        <input type="hidden" name="tur" value="{{ $type }}">
        <div class="min-w-0 flex-1 sm:max-w-md">
            <x-input id="search-page" name="q" type="search" :label="__('community.query')" :value="$query" maxlength="100" required />
        </div>
        <x-button class="mt-6">{{ __('community.search') }}</x-button>
    </form>

    <nav aria-label="{{ __('community.search_types') }}" class="mt-3 flex gap-5 border-b border-line px-4">
        @foreach (['konu' => 'search_discussions', 'yorum' => 'search_comments'] as $value => $key)
            <a href="{{ route('search', ['q' => $query, 'tur' => $value]) }}" @if ($type === $value) aria-current="page" @endif class="-mb-px border-b-2 border-transparent py-2 text-muted hover:text-ink aria-[current]:border-accent aria-[current]:text-ink">{{ __("community.$key") }}</a>
        @endforeach
    </nav>

    @if ($results === null && ($query === '' || $errors->any()))
        <x-empty-state icon="search" :title="__('community.search_start')">{{ __('community.search_start_hint') }}</x-empty-state>
    @elseif ($results === null || $results->isEmpty())
        <x-empty-state icon="search" :title="__('community.no_results')">{{ __('community.no_results_hint') }}</x-empty-state>
    @else
        <p class="border-b border-line px-4 py-2 text-xs text-muted"><x-count key="community.results" :value="$results->total()" /></p>
        @if ($type === 'yorum')
            <x-comment-list :comments="$results" author />
        @else
            <ul class="divide-y divide-line">
                @foreach ($results as $discussion)
                    <li class="px-4 py-2.5">
                        <h2 class="text-base leading-snug wrap-anywhere"><a href="{{ $discussion->url() }}" class="text-accent hover:underline">{{ $discussion->title }}</a></h2>
                        <x-excerpt :of="$discussion" />
                        <p class="mt-0.5 flex flex-wrap gap-x-3 text-xs leading-5 text-muted">
                            <x-user-link :user="$discussion->user" />
                            <x-count key="forum.comments" :value="$discussion->comments_count" />
                            <x-time :at="$discussion->created_at" />
                            <a href="{{ route('categories.show', $discussion->category) }}" class="text-accent hover:underline">{{ $discussion->category->name }}</a>
                        </p>
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($results->hasPages())
            <div class="border-t border-line">{{ $results->links() }}</div>
        @endif
    @endif
</x-layout>
