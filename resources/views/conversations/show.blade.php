<x-layout :title="$conversation->subject" :breadcrumbs="[[__('messages.title'), route('conversations.index')], [$conversation->subject, null]]">
    <x-page-header :title="$conversation->subject" :intro="$other ? __('messages.with', ['name' => $other->username]) : null">
        @include('admin._confirm', [
            'action' => route('conversations.destroy', $conversation),
            'label' => __('messages.leave'),
            'question' => __('messages.confirm_leave'),
            'confirm' => __('messages.confirm_leave_button'),
        ])
    </x-page-header>

    @if ($messages->hasPages())
        <div class="border-b border-line px-4 py-2">{{ $messages->links() }}</div>
    @endif

    @foreach ($messages as $message)
        <article id="mesaj-{{ $message->id }}" class="flex gap-3 border-b border-line px-4 py-3">
            <x-avatar :user="$message->user" />
            <div class="min-w-0 flex-1">
                <p class="mb-1 flex flex-wrap items-center gap-x-2">
                    <a href="{{ route('users.show', $message->user) }}" class="font-semibold text-accent hover:underline">{{ $message->user->username }}</a>
                    <x-role-tag :user="$message->user" />
                    <x-time :at="$message->created_at" class="text-xs text-muted" />
                </p>
                <div class="post-body">{!! $message->body_html !!}</div>
            </div>
        </article>
    @endforeach

    @if ($messages->hasPages())
        <div class="border-b border-line px-4 py-2">{{ $messages->links() }}</div>
    @endif

    @if ($canReply)
        <form method="POST" action="{{ route('messages.store', $conversation) }}" class="space-y-3 px-4 py-4">
            @csrf
            <x-markdown-editor name="body" :label="__('messages.reply')" rows="5" maxlength="10000" required />
            <x-button>{{ __('messages.send') }}</x-button>
        </form>
    @else
        <p class="px-4 py-4 text-muted">{{ __($other?->isBanned() ? 'messages.other_banned' : 'messages.cannot_reply') }}</p>
    @endif
</x-layout>
