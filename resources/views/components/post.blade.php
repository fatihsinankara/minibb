{{-- One post of a discussion: the opening post or a comment. Slots: actions, tags. anchor: a second id, its place in the discussion. --}}
@props(['post', 'link', 'anchor' => null])

<article {{ $attributes->class('flex gap-3 px-4 py-4') }}>
    <a href="{{ route('users.show', $post->user) }}" tabindex="-1" aria-hidden="true" class="self-start">
        <x-avatar :user="$post->user" />
    </a>
    <div @if ($anchor) id="{{ $anchor }}" @endif class="min-w-0 flex-1 scroll-mt-4">
        <header class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
            <x-user-link :user="$post->user" class="font-semibold" />
            <x-role-tag :user="$post->user" />
            {{ $tags ?? '' }}
            <a href="{{ $link }}" class="text-xs text-muted hover:text-accent hover:underline"><x-time :at="$post->created_at" /></a>
            @if ($post->edited_at)
                <span class="text-xs text-muted">{{ __('forum.edited') }} <x-time :at="$post->edited_at" /></span>
            @endif
        </header>
        <div class="post-body mt-1.5">{!! $post->body_html !!}</div>
        @if (isset($actions) && $actions->hasActualContent())
            <footer class="-ml-1.5 mt-2 flex flex-wrap items-center gap-x-1">{{ $actions }}</footer>
        @endif
    </div>
</article>
