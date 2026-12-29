<x-layout :title="__('messages.title')" :breadcrumbs="[[__('messages.title'), null]]">
    <x-page-header :title="__('messages.title')">
        @can('create', \App\Models\Conversation::class)
            <x-button :href="route('conversations.create')">{{ __('messages.new') }}</x-button>
        @endcan
    </x-page-header>

    @if ($conversations->isEmpty())
        <x-empty-state icon="mail" :title="__('messages.empty')">{{ __('messages.empty_hint') }}</x-empty-state>
    @else
        <ul>
            @foreach ($conversations as $conversation)
                <li class="flex gap-3 border-b border-line px-4 py-2.5">
                    @if ($conversation->other)
                        <x-avatar :user="$conversation->other" />
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('conversations.show', $conversation) }}" @class(['min-w-0 text-accent wrap-anywhere hover:underline', 'font-semibold' => $conversation->unread])>{{ $conversation->subject }}</a>
                            @if ($conversation->unread)
                                <x-tag tone="notice">{{ __('messages.unread') }}</x-tag>
                            @endif
                        </p>
                        <p class="truncate text-muted">{{ $conversation->excerpt }}</p>
                        <p class="text-xs text-muted">{{ $conversation->other?->username }} · <x-time :at="$conversation->last_message_at" /></p>
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="px-4 py-3">{{ $conversations->links() }}</div>
    @endif
</x-layout>
