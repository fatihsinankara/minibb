{{-- A plain textarea without JavaScript. Quotes arrive as window event "editor:quote" with { author, text }. --}}
@props(['name', 'label', 'value' => null, 'id' => null, 'rows' => 8, 'hint' => __('ui.editor.hint'), 'bag' => 'default'])

@php
    $id ??= $name;
    $error = $errors->getBag($bag)->first($name);
    $previewUrl = Route::has('markdown.preview') ? route('markdown.preview') : null;
    $tools = [
        ['bold', 'bold', "wrap('**')"],
        ['italic', 'italic', "wrap('*')"],
        ['strike', 'strikethrough', "wrap('~~')"],
        ['list', 'list', "prefixLines('list')"],
        ['ordered_list', 'list-numbers', "prefixLines('ordered')"],
        ['quote', 'quote', "prefixLines('quote')"],
        ['code', 'code', 'code()'],
        ['link', 'link', 'link()'],
        ['image', 'photo', 'link(true)'],
    ];
@endphp

<x-field :$id :$label :$error :$hint :class="$attributes->get('class')">
    <div x-data="markdownEditor({{ Js::from([
            'previewUrl' => $previewUrl,
            'texts' => [
                'wrote' => __('ui.editor.wrote'),
                'imageAlt' => __('ui.editor.image_alt'),
                'loading' => __('ui.editor.loading'),
                'nothing' => __('ui.editor.nothing'),
                'failed' => __('ui.editor.failed'),
            ],
        ]) }})"
        @editor:quote.window="quote($event.detail)"
        @class(['overflow-hidden rounded border', 'border-danger' => $error, 'border-line-strong' => ! $error])>
        <div x-show="ready" x-cloak class="flex flex-wrap items-center gap-x-3 border-b border-line bg-sunken px-1.5 py-1">
            <div role="group" aria-label="{{ __('ui.editor.toolbar') }}" class="flex flex-wrap">
                @foreach ($tools as [$key, $icon, $action])
                    <button type="button" @click="{{ $action }}" :disabled="preview" title="{{ __("ui.editor.$key") }}" aria-label="{{ __("ui.editor.$key") }}"
                        class="grid size-8 place-items-center rounded text-muted hover:bg-accent-soft hover:text-ink disabled:opacity-40">
                        <x-dynamic-component :component="'tabler-'.$icon" class="size-4.5" />
                    </button>
                @endforeach
            </div>
            @if ($previewUrl)
                <div class="ml-auto flex">
                    <button type="button" @click="preview = false; $nextTick(() => field.focus())" :aria-pressed="! preview" class="rounded px-2.5 py-1 text-muted aria-pressed:bg-accent-soft aria-pressed:text-accent">{{ __('ui.editor.write') }}</button>
                    <button type="button" @click="showPreview()" :aria-pressed="preview" class="rounded px-2.5 py-1 text-muted aria-pressed:bg-accent-soft aria-pressed:text-accent">{{ __('ui.editor.preview') }}</button>
                </div>
            @endif
        </div>

        <textarea x-ref="field" x-show="! preview" id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" aria-describedby="{{ $id }}-help" @if ($error) aria-invalid="true" @endif
            @keydown.ctrl.b.prevent="wrap('**')" @keydown.meta.b.prevent="wrap('**')" @keydown.ctrl.i.prevent="wrap('*')" @keydown.meta.i.prevent="wrap('*')"
            {{ $attributes->except('class')->class('block max-h-[70vh] min-h-32 w-full resize-y bg-surface px-3 py-2 text-base leading-relaxed text-ink -outline-offset-2 placeholder:text-muted sm:text-sm') }}>{{ old($name, $value) }}</textarea>

        <div x-show="preview" x-cloak class="min-h-32 bg-surface px-3 py-2" aria-live="polite">
            <p x-show="message" x-text="message" class="text-muted"></p>
            <div x-show="html" x-html="html" class="post-body"></div>
        </div>
    </div>
</x-field>
