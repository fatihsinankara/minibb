<x-layout :title="__('messages.new')" :breadcrumbs="[[__('messages.title'), route('conversations.index')], [__('messages.new'), null]]">
    <x-page-header :title="__('messages.new')" />

    <form method="POST" action="{{ route('conversations.store') }}" class="space-y-4 px-4 py-4">
        @csrf
        <x-input name="recipient" :label="__('messages.recipient')" :value="$recipient" :hint="__('messages.recipient_hint')" autocomplete="off" autocapitalize="none" spellcheck="false" required />
        <x-input name="subject" :label="__('messages.subject')" minlength="3" maxlength="150" required />
        <x-markdown-editor name="body" :label="__('messages.body')" maxlength="10000" required />
        <div class="flex flex-wrap gap-2">
            <x-button>{{ __('messages.send') }}</x-button>
            <x-button :href="route('conversations.index')" variant="quiet">{{ __('messages.cancel') }}</x-button>
        </div>
    </form>
</x-layout>
