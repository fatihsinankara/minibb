{{-- A top category counts its subcategories in. --}}
@php($children = $category->relationLoaded('children') ? $category->children : collect())

<div class="gap-x-6 px-4 py-3 md:flex">
    <div class="min-w-0 flex-1">
        <h2 class="text-base leading-snug wrap-anywhere"><a href="{{ route('categories.show', $category) }}" class="text-accent hover:underline">{{ $category->name }}</a></h2>
        @if ($category->description)
            <p class="wrap-anywhere">{{ $category->description }}</p>
        @endif
        <p class="flex flex-wrap gap-x-3 text-xs leading-5 text-muted">
            <x-count key="forum.discussions" :value="$category->discussions_count + $children->sum('discussions_count')" />
            <x-count key="forum.comments" :value="$category->comments_count + $children->sum('comments_count')" />
        </p>
    </div>
    @if ($latest = $category->latestDiscussion)
        <div class="mt-1 min-w-0 text-xs leading-5 text-muted md:mt-0 md:w-64">
            <p class="truncate"><span class="md:sr-only">{{ __('forum.latest') }}</span> <a href="{{ $latest->url() }}" class="text-sm text-ink hover:text-accent hover:underline">{{ $latest->title }}</a></p>
            <p class="flex gap-x-3"><x-user-link :user="$latest->lastCommenter ?? $latest->user" class="text-muted" /> <x-time :at="$latest->last_activity_at" /></p>
        </div>
    @endif
</div>
