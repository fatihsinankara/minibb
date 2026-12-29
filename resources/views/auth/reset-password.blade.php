<x-auth-page :title="__('account.reset_title')">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ request()->route('token') }}">
        <x-input name="email" type="email" :label="__('account.email')" :value="request('email')" autocomplete="email" required />
        <x-input name="password" type="password" :label="__('account.new_password')" :hint="__('account.password_hint')" autocomplete="new-password" minlength="8" required autofocus />
        <x-input name="password_confirmation" type="password" :label="__('account.new_password_confirmation')" autocomplete="new-password" required />
        <x-button class="w-full">{{ __('account.reset_submit') }}</x-button>
    </form>
</x-auth-page>
