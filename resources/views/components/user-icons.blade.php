{{-- Icon links to the member's own pages, with unread counts. --}}
@props(['only' => ['notifications.index', 'conversations.index', 'bookmarks.index', 'account.edit']])

@php
    $icons = [
        'notifications.index' => ['bell', __('ui.nav.notifications'), \App\Support\LayoutData::unreadNotifications(auth()->user())],
        'conversations.index' => ['mail', __('ui.nav.messages'), \App\Support\LayoutData::unreadConversations(auth()->user())],
        'bookmarks.index' => ['bookmark', __('ui.nav.bookmarks'), 0],
        'account.edit' => ['settings', __('ui.nav.settings'), 0],
    ];
@endphp

@foreach (Arr::only($icons, $only) as $name => [$icon, $label, $unread])
    <x-route-link :$name :title="$label" class="relative grid size-9 place-items-center rounded hover:bg-header-strong/15 aria-[current]:bg-header-strong/15">
        <x-dynamic-component :component="'tabler-'.$icon" class="size-5" />
        <span class="sr-only">{{ $label }}</span>
        @if ($unread > 0)
            <span class="absolute right-0 top-0 min-w-4 rounded-full bg-notice px-1 text-center text-[0.6875rem] font-semibold leading-4 text-on-notice">
                <span aria-hidden="true">{{ $unread > 99 ? '99+' : $unread }}</span>
                <span class="sr-only">{{ trans_choice('ui.unread', $unread) }}</span>
            </span>
        @endif
    </x-route-link>
@endforeach
