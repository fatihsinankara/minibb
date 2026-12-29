<x-layout :title="__('forum.new_discussion')" :breadcrumbs="[[__('forum.new_discussion'), null]]">
    <x-page-header :title="__('forum.new_discussion')" />

    <x-draft-form :action="route('discussions.store')" :$draft class="p-4">
        <x-category-select :$categories :label="__('forum.category')" :value="$selected" class="max-w-sm" required />
        <x-input name="title" :label="__('forum.title')" :value="$draft?->title" minlength="5" maxlength="150" autocomplete="off" required />
        <x-markdown-editor name="body" :label="__('forum.body')" :value="$draft?->body" rows="14" maxlength="20000" required />
        <x-slot:buttons>
            <x-button>{{ __('forum.publish') }}</x-button>
        </x-slot:buttons>
    </x-draft-form>
</x-layout>
