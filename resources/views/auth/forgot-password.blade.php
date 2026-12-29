<x-auth-page :title="__('account.forgot_title')" :intro="__('account.forgot_intro')">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <x-input name="email" type="email" :label="__('account.email')" autocomplete="email" required autofocus />
        <x-button class="w-full">{{ __('account.forgot_submit') }}</x-button>
    </form>
</x-auth-page>
