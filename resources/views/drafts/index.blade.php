<x-layout :title="__('community.drafts')" :breadcrumbs="[[__('community.drafts'), null]]">
    <x-page-header :title="__('community.drafts')" />

    @if ($drafts->isEmpty())
        <x-empty-state icon="file-pencil" :title="__('community.no_drafts')">{{ __('community.no_drafts_hint') }}</x-empty-state>
    @else
        <ul class="divide-y divide-line">
            @foreach ($drafts as $draft)
                @php
                    $url = match (true) {
                        $draft->discussion_id === null => route('discussions.create', ['taslak' => $draft->id]),
                        $draft->discussion === null => null,
                        default => route('discussions.show', [$draft->discussion, $draft->discussion->slug, 'taslak' => $draft->id]).'#yorum-yaz',
                    };
                    $title = $draft->discussion_id === null
                        ? ($draft->title ?: __('community.draft_untitled'))
                        : ($draft->discussion?->title ?? __('community.draft_target_gone'));
                @endphp
                <li class="flex items-start gap-3 px-4 py-2.5">
                    <div class="min-w-0 flex-1">
                        <h2 class="text-base leading-snug wrap-anywhere">
                            @if ($url)
                                <a href="{{ $url }}" class="text-accent hover:underline">{{ $title }}</a>
                            @else
                                <span class="text-muted">{{ $title }}</span>
                            @endif
                        </h2>
                        @if ($draft->body)
                            <p class="mt-0.5 wrap-anywhere">{{ Str::limit(Str::squish($draft->body), 180) }}</p>
                        @endif
                        <p class="mt-0.5 flex flex-wrap gap-x-3 text-xs leading-5 text-muted">
                            <span>{{ __($draft->discussion_id === null ? 'community.draft_new' : 'community.draft_reply') }}</span>
                            <x-time :at="$draft->updated_at" />
                            @if ($draft->category)
                                <span>{{ $draft->category->name }}</span>
                            @endif
                        </p>
                    </div>
                    <form method="POST" action="{{ route('drafts.destroy', $draft) }}">
                        @csrf
                        @method('DELETE')
                        <x-button variant="quiet" size="sm" :aria-label="__('community.draft_delete').': '.$title">{{ __('forum.delete') }}</x-button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
</x-layout>
