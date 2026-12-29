{{-- Thank or bookmark: a form that POSTs to add and DELETEs to remove, updated in place with JavaScript. --}}
@props(['action', 'active', 'off', 'on', 'count' => null])

<form method="POST" action="{{ $action }}" x-data="toggleAction({{ Js::from(['active' => (bool) $active, 'count' => $count, 'on' => $on, 'off' => $off, 'failed' => __('community.action_failed')]) }})" @submit.prevent="toggle($el)" class="inline-flex flex-wrap items-center">
    @csrf
    @if ($active)
        @method('DELETE')
    @endif
    <x-post-action :aria-pressed="$active ? 'true' : 'false'" ::aria-pressed="active" ::disabled="busy">
        <span x-text="active ? on : off">{{ $active ? $on : $off }}</span>
        @if ($count !== null)
            <span x-show="count > 0" x-text="count" @style(['display: none' => $count < 1])>{{ $count }}</span>
        @endif
    </x-post-action>
    <span role="alert" x-text="error" class="text-xs text-danger"></span>
</form>
