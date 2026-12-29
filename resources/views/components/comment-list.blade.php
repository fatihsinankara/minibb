{{-- Comments outside their discussion: title, excerpt, meta. Each comment needs discussion.category. --}}
@props(['comments', 'author' => false])

<ul class="divide-y divide-line">
    @foreach ($comments as $comment)
        <li class="px-4 py-2.5">
            <h2 class="text-base leading-snug wrap-anywhere">
                <a href="{{ route('comments.show', $comment) }}" class="text-accent hover:underline">{{ $comment->discussion->title }}</a>
            </h2>
            <x-excerpt :of="$comment" />
            <p class="mt-0.5 flex flex-wrap gap-x-3 text-xs leading-5 text-muted">
                @if ($author)
                    <x-user-link :user="$comment->user" />
                @endif
                <x-time :at="$comment->created_at" />
                <a href="{{ route('categories.show', $comment->discussion->category) }}" class="text-accent hover:underline">{{ $comment->discussion->category->name }}</a>
            </p>
        </li>
    @endforeach
</ul>
