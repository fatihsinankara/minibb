<x-layout :title="__('forum.edit_discussion')" :breadcrumbs="[[$discussion->title, $discussion->url()], [__('forum.edit_discussion'), null]]">
    <x-page-header :title="__('forum.edit_discussion')" />

    <form method="POST" action="{{ route('discussions.update', $discussion) }}" class="space-y-4 p-4">
        @csrf
        @method('PUT')
        <x-input name="title" :label="__('forum.title')" :value="$discussion->title" minlength="5" maxlength="150" autocomplete="off" required />
        <x-markdown-editor name="body" :label="__('forum.body')" :value="$discussion->body" rows="14" maxlength="20000" required />
        <div class="flex gap-2">
            <x-button>{{ __('forum.save') }}</x-button>
            <x-button :href="$discussion->url()" variant="quiet">{{ __('forum.cancel') }}</x-button>
        </div>
    </form>
</x-layout>
