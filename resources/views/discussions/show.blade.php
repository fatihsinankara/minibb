@php
    $category = $discussion->category;
    $breadcrumbs = [[__('ui.nav.categories'), route('categories.index')]];

    if ($category->parent) {
        $breadcrumbs[] = [$category->parent->name, route('categories.show', $category->parent)];
    }

    $breadcrumbs[] = [$category->name, route('categories.show', $category)];
    $breadcrumbs[] = [$discussion->title, null];
@endphp

<x-layout :title="$discussion->title" :description="Str::limit(Str::squish(html_entity_decode(strip_tags($discussion->body_html), ENT_QUOTES | ENT_HTML5)), 155)" :$breadcrumbs>
    @if ($discussion->trashed())
        <div class="flex flex-wrap items-center gap-3 border-b border-line bg-danger-soft px-4 py-2.5">
            <p>{{ __('forum.discussion_is_deleted') }}</p>
            @can('restore', $discussion)
                <form method="POST" action="{{ route('admin.discussions.restore', $discussion) }}">
                    @csrf
                    <x-button variant="secondary" size="sm">{{ __('forum.restore') }}</x-button>
                </form>
            @endcan
        </div>
    @endif

    <div class="border-b border-line px-4 py-3">
        <h1 class="text-lg font-semibold leading-snug wrap-anywhere">{{ $discussion->title }}</h1>
        <div class="mt-0.5 flex flex-wrap items-center gap-x-3 text-xs leading-6 text-muted">
            @if ($discussion->isPinned())
                <x-tag tone="accent">{{ __('forum.pinned') }}</x-tag>
            @endif
            @if ($discussion->isLocked())
                <x-tag>{{ __('forum.locked_tag') }}</x-tag>
            @endif
            <x-count key="forum.views" :value="$discussion->views_count" />
            <x-count key="forum.comments" :value="$discussion->comments_count" />
            @if (auth()->check() && ! $discussion->trashed())
                <x-toggle-action :action="route('bookmarks.store', $discussion)" :active="$discussion->is_bookmarked" :off="__('community.bookmark')" :on="__('community.bookmarked')" />
            @endif
            @if (! $discussion->trashed() && auth()->user()?->can('pin', $discussion))
                @include('discussions._manage')
            @endif
        </div>
    </div>

    @if ($comments->onFirstPage())
        <x-post :post="$discussion" :link="$discussion->url()">
            <x-slot:actions>
                <x-thanks :post="$discussion" :action="route('discussions.thanks.store', $discussion)" />
                @can('reply', $discussion)
                    <x-quote-action :post="$discussion" />
                @endcan
                @can('update', $discussion)
                    <x-post-action :href="route('discussions.edit', $discussion)">{{ __('forum.edit') }}</x-post-action>
                @endcan
                @can('report', $discussion)
                    <x-report-action :action="route('discussions.reports.store', $discussion)" id="bildir-konu" />
                @endcan
            </x-slot:actions>
        </x-post>
    @endif

    <section aria-labelledby="yorumlar" class="border-t border-line">
        <h2 id="yorumlar" class="bg-sunken px-4 py-2 font-semibold">{{ __('forum.comments_heading') }}</h2>

        @foreach ($comments as $comment)
            <x-post :post="$comment" :link="route('comments.show', $comment)" id="yorum-{{ $comment->id }}" :anchor="'s'.($comments->firstItem() + $loop->index)" @class(['scroll-mt-2 border-t border-line target:bg-accent-soft', 'opacity-75' => $comment->trashed()])>
                <x-slot:tags>
                    @if ($comment->trashed())
                        <x-tag tone="danger">{{ __('forum.deleted_tag') }}</x-tag>
                    @endif
                </x-slot:tags>
                <x-slot:actions>
                    @if ($comment->trashed())
                        @can('restore', $comment)
                            <form method="POST" action="{{ route('admin.comments.restore', $comment) }}">
                                @csrf
                                <x-post-action>{{ __('forum.restore') }}</x-post-action>
                            </form>
                        @endcan
                    @else
                        <x-thanks :post="$comment" :action="route('comments.thanks.store', $comment)" />
                        @can('reply', $discussion)
                            <x-quote-action :post="$comment" />
                        @endcan
                        @can('update', $comment)
                            <x-post-action :href="route('comments.edit', $comment)">{{ __('forum.edit') }}</x-post-action>
                        @endcan
                        @can('report', $comment)
                            <x-report-action :action="route('comments.reports.store', $comment)" id="bildir-{{ $comment->id }}" />
                        @endcan
                        @can('delete', $comment)
                            <x-confirm-action :action="route('comments.destroy', $comment)" :label="__('forum.delete')" :question="__('forum.confirm_delete_comment')" />
                        @endcan
                    @endif
                </x-slot:actions>
            </x-post>
        @endforeach

        @if ($comments->isEmpty())
            <p class="border-t border-line px-4 py-6 text-muted">{{ __('forum.no_comments') }}</p>
        @endif
    </section>

    @if ($comments->hasPages())
        <div class="border-t border-line">{{ $comments->links() }}</div>
    @endif

    <section id="yorum-yaz" class="border-t border-line p-4">
        @guest
            <p class="text-muted"><a href="{{ route('login') }}" class="text-accent hover:underline">{{ __('forum.login_to_comment') }}</a></p>
        @else
            @php($reply = Gate::inspect('reply', $discussion))
            @if ($reply->allowed())
                <x-draft-form :action="route('comments.store', $discussion)" :$draft :$discussion>
                    <x-markdown-editor name="body" :label="__('forum.write_comment')" :value="$draft?->body" rows="6" maxlength="20000" required />
                    <x-slot:buttons>
                        <x-button>{{ __('forum.send_comment') }}</x-button>
                    </x-slot:buttons>
                </x-draft-form>
            @elseif ($reply->message())
                <p class="text-muted">{{ $reply->message() }}</p>
            @endif
        @endguest
    </section>
</x-layout>
