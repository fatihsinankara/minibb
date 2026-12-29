<x-profile :$user :title="__('forum.profile.comments')">
    @if ($comments->isEmpty())
        <p class="px-4 py-6 text-muted">{{ __('forum.profile.no_comments') }}</p>
    @else
        <x-comment-list :$comments />
        @if ($comments->hasPages())
            <div class="border-t border-line">{{ $comments->links() }}</div>
        @endif
    @endif
</x-profile>
