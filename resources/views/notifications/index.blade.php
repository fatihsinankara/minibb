<x-layout :title="__('community.notifications')" :breadcrumbs="[[__('community.notifications'), null]]">
    <x-page-header :title="__('community.notifications')">
        @if (App\Support\LayoutData::unreadNotifications(auth()->user()) > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <x-button variant="quiet" size="sm">{{ __('community.mark_all_read') }}</x-button>
            </form>
        @endif
    </x-page-header>

    @if ($notifications->isEmpty())
        <x-empty-state icon="bell" :title="__('community.no_notifications')">{{ __('community.no_notifications_hint') }}</x-empty-state>
    @else
        <ul class="divide-y divide-line">
            @foreach ($notifications as $notification)
                <li @class(['border-l-3 px-4 py-2.5', 'border-l-accent bg-accent-soft' => ! $notification->read_at, 'border-l-transparent' => $notification->read_at])>
                    <p class="wrap-anywhere">
                        @unless ($notification->read_at)
                            <span class="sr-only">{{ __('community.unread') }}:</span>
                        @endunless
                        {{ $notification->text }}
                        @if ($notification->title !== null)
                            <a href="{{ route('notifications.show', $notification->id) }}" class="text-accent hover:underline">{{ $notification->title }}</a>
                        @else
                            <span class="text-muted">{{ __('community.target_gone') }}</span>
                        @endif
                    </p>
                    <p class="text-xs text-muted"><x-time :at="$notification->created_at" /></p>
                </li>
            @endforeach
        </ul>
        @if ($notifications->hasPages())
            <div class="border-t border-line">{{ $notifications->links() }}</div>
        @endif
    @endif
</x-layout>
