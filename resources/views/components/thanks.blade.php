@props(['post', 'action'])

@can('thank', $post)
    <x-toggle-action :$action :active="$post->is_thanked" :count="$post->thanks_count" :off="__('community.thank')" :on="__('community.thanked')" />
@elseif ($post->thanks_count > 0)
    <span class="px-1.5 py-1 text-xs text-muted"><x-count key="community.thanks_count" :value="$post->thanks_count" /></span>
@endcan
