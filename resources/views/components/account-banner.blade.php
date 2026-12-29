@php($user = auth()->user())

@if ($user?->isBanned())
    <div class="border-b border-line bg-danger-soft px-4 py-2.5">
        <p class="font-semibold text-danger">{{ __('ui.banned_banner') }}</p>
        @if ($user->ban_reason)
            <p>{{ __('ui.banned_reason', ['reason' => $user->ban_reason]) }}</p>
        @endif
    </div>
@elseif ($user && ! $user->hasVerifiedEmail() && ! request()->routeIs('verification.notice'))
    <form method="POST" action="{{ route('verification.send') }}" class="flex flex-wrap items-center gap-x-3 gap-y-2 border-b border-line bg-notice-soft px-4 py-2.5">
        @csrf
        <p class="wrap-anywhere">{{ __('ui.unverified_banner', ['email' => $user->email]) }}</p>
        <x-button variant="secondary" size="sm">{{ __('ui.resend') }}</x-button>
    </form>
@endif
