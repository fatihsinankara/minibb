<x-auth-page :title="__('account.verify_title')" :intro="__('account.verify_intro', ['email' => auth()->user()->email])">
    <form method="POST" action="{{ route('verification.send') }}" class="flex flex-wrap gap-2">
        @csrf
        <x-button>{{ __('account.verify_resend') }}</x-button>
        <x-button :href="route('account.edit')" variant="secondary">{{ __('account.verify_change') }}</x-button>
    </form>
</x-auth-page>
