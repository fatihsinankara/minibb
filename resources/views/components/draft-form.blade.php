{{-- A form that saves itself as a draft while it is being written. --}}
@props(['action', 'draft' => null, 'discussion' => null])

<form method="POST" action="{{ $action }}" @input="changed()" @change="changed()" @submit="submitting($event)" @visibilitychange.document="flush()" @pageshow.window="leaving = false"
    x-data="draftForm({{ Js::from([
        'url' => route('drafts.store'),
        'discussionId' => $discussion?->id,
        'texts' => ['saving' => __('forum.draft.saving'), 'saved' => __('forum.draft.saved'), 'failed' => __('forum.draft.failed')],
    ]) }})" {{ $attributes->class('space-y-4') }}>
    @csrf
    <input type="hidden" name="taslak" x-ref="draft" value="{{ old('taslak', $draft?->id) }}">
    {{ $slot }}
    <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
        {{ $buttons }}
        <p role="status" class="text-xs text-muted">
            <span x-text="message" :class="state === 'failed' && 'text-danger'"></span>
            <button type="button" x-cloak x-show="state === 'failed'" @click="save()" class="text-danger underline">{{ __('forum.draft.retry') }}</button>
        </p>
    </div>
</form>
