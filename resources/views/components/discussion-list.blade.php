{{-- Rows from Discussion::forListing(), with pages when a paginator is given. The slot replaces the empty state. --}}
@props(['discussions'])

@if ($discussions->isEmpty())
    {{ $slot }}
@else
    <ul class="divide-y divide-line">
        @foreach ($discussions as $discussion)
            @php
                $page = fn (int $position) => $discussion->url().($position > $discussion::COMMENTS_PER_PAGE ? '?page='.(int) ceil($position / $discussion::COMMENTS_PER_PAGE) : '').'#s'.$position;
            @endphp
            <li class="flex gap-3 px-4 py-2.5">
                <a href="{{ route('users.show', $discussion->user) }}" aria-label="{{ __('forum.profile_of', ['user' => $discussion->user->username]) }}" class="self-start rounded">
                    <x-avatar :user="$discussion->user" />
                </a>
                <div class="min-w-0 flex-1">
                    <h2 class="text-base leading-snug wrap-anywhere">
                        <a href="{{ $discussion->url() }}" class="text-accent hover:underline">{{ $discussion->title }}</a>
                        @if ($discussion->unread_count > 0)
                            <x-tag tone="notice" :href="$page($discussion->comments_count - $discussion->unread_count + 1)"><x-count key="forum.unread" :value="$discussion->unread_count" /></x-tag>
                        @elseif ($discussion->is_new)
                            <x-tag tone="notice">{{ __('forum.new') }}</x-tag>
                        @endif
                        @if ($discussion->isPinned())
                            <x-tag tone="accent">{{ __('forum.pinned') }}</x-tag>
                        @endif
                        @if ($discussion->isLocked())
                            <x-tag>{{ __('forum.locked_tag') }}</x-tag>
                        @endif
                    </h2>
                    <p class="mt-0.5 flex flex-wrap gap-x-3 text-xs leading-5 text-muted">
                        <span>{{ __('forum.opened', ['user' => $discussion->user->username]) }}</span>
                        <x-count key="forum.views" :value="$discussion->views_count" />
                        <x-count key="forum.comments" :value="$discussion->comments_count" />
                        @if ($discussion->comments_count > 0 && $discussion->lastCommenter)
                            <a href="{{ $page($discussion->comments_count) }}" class="hover:text-accent hover:underline">{{ __('forum.last_comment', ['user' => $discussion->lastCommenter->username]) }}, <x-time :at="$discussion->last_activity_at" /></a>
                        @else
                            <x-time :at="$discussion->created_at" />
                        @endif
                        <a href="{{ route('categories.show', $discussion->category) }}" class="text-accent hover:underline">{{ $discussion->category->name }}</a>
                    </p>
                </div>
            </li>
        @endforeach
    </ul>

    @if ($discussions instanceof \Illuminate\Contracts\Pagination\Paginator && $discussions->hasPages())
        <div class="border-t border-line">{{ $discussions->links() }}</div>
    @endif
@endif
