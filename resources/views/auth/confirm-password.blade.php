<x-auth-page :title="__('account.confirm_title')" :intro="__('account.confirm_intro')">
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf
        <x-input name="password" type="password" :label="__('account.password')" autocomplete="current-password" required autofocus />
        <x-button class="w-full">{{ __('account.confirm_submit') }}</x-button>
    </form>
</x-auth-page>
