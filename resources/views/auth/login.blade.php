<x-auth-page :title="__('account.login')">
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <x-input name="email" :label="__('account.login_field')" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus />
        <x-input name="password" type="password" :label="__('account.password')" autocomplete="current-password" required />
        <div class="flex flex-wrap items-center justify-between gap-2">
            <x-checkbox name="remember" :label="__('account.remember')" />
            <a href="{{ route('password.request') }}" class="text-accent hover:underline">{{ __('account.forgot_link') }}</a>
        </div>
        <x-button class="w-full">{{ __('account.login') }}</x-button>
    </form>
    <p class="mt-5 text-muted">{{ __('account.no_account') }} <a href="{{ route('register') }}" class="text-accent hover:underline">{{ __('account.register') }}</a></p>
</x-auth-page>
