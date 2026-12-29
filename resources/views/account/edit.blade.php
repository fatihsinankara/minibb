@php($user = auth()->user())

<x-layout :title="__('account.settings')" :breadcrumbs="[[__('account.settings'), null]]">
    <x-page-header :title="__('account.settings')">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-button variant="secondary" size="sm"><x-tabler-logout class="size-4" />{{ __('account.logout') }}</x-button>
        </form>
    </x-page-header>

    <div class="max-w-2xl space-y-5 p-4">
        @if ($user->isBanned())
            <p class="text-muted">{{ __('account.banned_profile') }}</p>
        @endif

        <x-panel :title="__('account.avatar')">
            <div class="flex flex-wrap items-start gap-4">
                <x-avatar :$user size="xl" />
                @unless ($user->isBanned())
                    <div class="min-w-0 flex-1 basis-56 space-y-3">
                        <form method="POST" action="{{ route('account.avatar.update') }}" enctype="multipart/form-data" class="space-y-3">
                            @csrf
                            <x-input name="avatar" type="file" bag="avatar" :label="__('account.avatar_file')" :hint="__('account.avatar_hint')" accept="image/jpeg,image/png,image/webp" required />
                            <x-button>{{ __('account.avatar_upload') }}</x-button>
                        </form>
                        @if ($user->avatar_path)
                            <form method="POST" action="{{ route('account.avatar.destroy') }}">
                                @csrf
                                @method('DELETE')
                                <x-button variant="danger" size="sm">{{ __('account.avatar_remove') }}</x-button>
                            </form>
                        @endif
                    </div>
                @endunless
            </div>
        </x-panel>

        <x-panel :title="__('account.profile')">
            <form method="POST" action="{{ route('user-profile-information.update') }}" class="space-y-4" x-data="{ email: {{ Js::from(old('email', $user->email)) }} }">
                @csrf
                @method('PUT')
                <x-input name="username" :label="__('account.username')" :value="$user->username" :hint="__('account.username_fixed')" disabled />
                <x-input name="email" type="email" bag="updateProfileInformation" :label="__('account.email')" :value="$user->email" :hint="__('account.email_change_hint')" autocomplete="email" maxlength="255" required x-model="email" />
                <div x-show="email.trim().toLowerCase() !== {{ Js::from($user->email) }}">
                    <x-input id="email_password" name="current_password" type="password" bag="updateProfileInformation" :label="__('account.current_password')" :hint="__('account.current_password_for_email')" autocomplete="current-password" />
                </div>
                <x-textarea name="bio" bag="updateProfileInformation" :label="__('account.bio')" :value="$user->bio" :hint="__('account.bio_hint')" maxlength="500" :disabled="$user->isBanned()" />
                <x-button>{{ __('account.save') }}</x-button>
            </form>
        </x-panel>

        <x-panel :title="__('account.change_password')">
            <form method="POST" action="{{ route('user-password.update') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <x-input name="current_password" type="password" bag="updatePassword" :label="__('account.current_password')" autocomplete="current-password" required />
                <x-input id="new_password" name="password" type="password" bag="updatePassword" :label="__('account.new_password')" :hint="__('account.password_hint')" autocomplete="new-password" minlength="8" required />
                <x-input name="password_confirmation" type="password" bag="updatePassword" :label="__('account.new_password_confirmation')" autocomplete="new-password" required />
                <x-button>{{ __('account.save') }}</x-button>
            </form>
        </x-panel>
    </div>
</x-layout>
