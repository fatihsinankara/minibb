<x-auth-page :title="__('account.register')">
    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf
        <x-input name="username" :label="__('account.username')" :hint="__('account.username_hint')" autocomplete="username" autocapitalize="none" spellcheck="false" minlength="3" maxlength="20" required autofocus />
        <x-input name="email" type="email" :label="__('account.email')" :hint="__('account.email_hint')" autocomplete="email" maxlength="255" required />
        <x-input name="password" type="password" :label="__('account.password')" :hint="__('account.password_hint')" autocomplete="new-password" minlength="8" required />
        <x-input name="password_confirmation" type="password" :label="__('account.password_confirmation')" autocomplete="new-password" required />
        <x-button class="w-full">{{ __('account.register') }}</x-button>
    </form>
    <p class="mt-5 text-muted">{{ __('account.have_account') }} <a href="{{ route('login') }}" class="text-accent hover:underline">{{ __('account.login') }}</a></p>
</x-auth-page>
