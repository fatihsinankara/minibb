<x-layout :title="__('forum.edit_comment')" :breadcrumbs="[[$comment->discussion->title, $comment->discussion->url()], [__('forum.edit_comment'), null]]">
    <x-page-header :title="__('forum.edit_comment')" />

    <form method="POST" action="{{ route('comments.update', $comment) }}" class="space-y-4 p-4">
        @csrf
        @method('PUT')
        <x-markdown-editor name="body" :label="__('forum.body')" :value="$comment->body" rows="10" maxlength="20000" required />
        <div class="flex gap-2">
            <x-button>{{ __('forum.save') }}</x-button>
            <x-button :href="route('comments.show', $comment)" variant="quiet">{{ __('forum.cancel') }}</x-button>
        </div>
    </form>
</x-layout>
