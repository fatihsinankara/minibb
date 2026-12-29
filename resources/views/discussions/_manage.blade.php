{{-- Staff menu of a discussion. --}}
<x-dropdown :label="__('forum.manage')" class="ml-auto">
    <x-slot:trigger><span class="text-xs">{{ __('forum.manage') }}</span></x-slot:trigger>

    <form method="POST" action="{{ route($discussion->isPinned() ? 'admin.discussions.unpin' : 'admin.discussions.pin', $discussion) }}">
        @csrf
        @if ($discussion->isPinned()) @method('DELETE') @endif
        <x-dropdown-item>{{ __($discussion->isPinned() ? 'forum.unpin' : 'forum.pin') }}</x-dropdown-item>
    </form>
    <form method="POST" action="{{ route($discussion->isLocked() ? 'admin.discussions.unlock' : 'admin.discussions.lock', $discussion) }}">
        @csrf
        @if ($discussion->isLocked()) @method('DELETE') @endif
        <x-dropdown-item>{{ __($discussion->isLocked() ? 'forum.unlock' : 'forum.lock') }}</x-dropdown-item>
    </form>
    <form method="POST" action="{{ route('admin.discussions.move', $discussion) }}" class="my-1 w-60 space-y-2 border-y border-line px-3 py-2">
        @csrf
        @method('PUT')
        <x-category-select :categories="App\Models\Category::tree(auth()->user())" :label="__('forum.move_to')" :value="$discussion->category_id" required />
        <x-button variant="secondary" size="sm">{{ __('forum.move') }}</x-button>
    </form>
    <x-confirm-action :action="route('discussions.destroy', $discussion)" :label="__('forum.delete')" :question="__('forum.confirm_delete_discussion')" class="px-1.5" />
</x-dropdown>
