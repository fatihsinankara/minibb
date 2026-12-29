<x-layout :title="$user->username" :sidebar="false" :breadcrumbs="[[__('ui.nav.admin'), route('admin.dashboard')], [__('admin.users'), route('admin.users.index')], [$user->username, null]]">
    @include('admin._nav')
    <x-page-header :title="$user->username">
        <x-button :href="route('users.show', $user)" variant="secondary" size="sm">{{ __('admin.view_profile') }}</x-button>
    </x-page-header>

    <div class="flex flex-wrap items-center gap-3 border-b border-line px-4 py-3">
        <x-avatar :user="$user" size="lg" />
        <div class="min-w-0">
            <p>@if ($user->isStaff()) <x-role-tag :user="$user" /> @else {{ $user->role->label() }} @endif</p>
            @if ($showEmail)
                <p class="text-muted break-all">{{ $user->email }}</p>
            @endif
            <p class="text-xs text-muted">{{ __('admin.joined') }}: <x-time :at="$user->created_at" /></p>
        </div>
        @if ($user->avatar_path && Gate::allows('removeAvatar', $user))
            <div class="ml-auto">
                @include('admin._confirm', [
                    'action' => route('admin.users.avatar.destroy', $user),
                    'label' => __('admin.remove_avatar'),
                    'question' => __('admin.confirm_avatar'),
                    'confirm' => __('admin.confirm_remove'),
                ])
            </div>
        @endif
    </div>

    <section class="border-b border-line px-4 py-4">
        <h2 class="mb-2 font-semibold">{{ __('admin.ban_status') }}</h2>
        @if ($user->isBanned())
            <p class="wrap-anywhere">{{ __('admin.banned_since') }}: <x-time :at="$user->banned_at" /></p>
            <p class="mb-3 wrap-anywhere">{{ __('admin.reason') }}: {{ $user->ban_reason }}</p>
        @else
            <p class="mb-3 text-muted">{{ __('admin.not_banned') }}</p>
        @endif

        @can('ban', $user)
            @if ($user->isBanned())
                @include('admin._confirm', [
                    'action' => route('admin.users.unban', $user),
                    'label' => __('admin.unban'),
                    'question' => __('admin.confirm_unban', ['name' => $user->username]),
                    'confirm' => __('admin.confirm_unban_button'),
                ])
            @else
                <details @if ($errors->has('reason')) open @endif>
                    <summary class="inline-flex min-h-7 w-fit items-center rounded border border-danger px-2.5 py-0.5 text-xs font-semibold text-danger hover:bg-danger-soft">{{ __('admin.ban') }}</summary>
                    <form method="POST" action="{{ route('admin.users.ban', $user) }}" class="mt-3 max-w-xl space-y-3">
                        @csrf
                        <x-input name="reason" :label="__('admin.reason')" maxlength="255" :hint="__('admin.reason_hint')" required />
                        <x-button variant="danger">{{ __('admin.confirm_ban', ['name' => $user->username]) }}</x-button>
                    </form>
                </details>
            @endif
        @else
            <p class="text-xs text-muted">{{ __('admin.cannot_ban') }}</p>
        @endcan
    </section>

    @can('changeRole', $user)
        <section class="border-b border-line px-4 py-4">
            <h2 class="mb-2 font-semibold">{{ __('admin.change_role') }}</h2>
            <form method="POST" action="{{ route('admin.users.role', $user) }}" class="flex flex-wrap items-end gap-2">
                @csrf
                @method('PUT')
                <x-select name="role" :label="__('admin.role')" :value="$user->role->value" :options="collect($roles)->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all()" />
                <x-button variant="secondary">{{ __('admin.save') }}</x-button>
            </form>
        </section>
    @endcan
</x-layout>
