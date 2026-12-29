@props(['name', 'label', 'id' => null, 'type' => 'text', 'value' => null, 'hint' => null, 'bag' => 'default'])

@php
    $id ??= $name;
    $error = $errors->getBag($bag)->first($name);
@endphp

<x-field :$id :$label :$error :$hint :class="$attributes->get('class')">
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" aria-describedby="{{ $id }}-help"
        @if (! in_array($type, ['password', 'file'])) value="{{ old($name, $value) }}" @endif
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->except('class')->class(['w-full rounded border bg-surface px-2.5 text-base text-ink placeholder:text-muted disabled:bg-sunken disabled:text-muted sm:text-sm', 'py-1.5 file:mr-3 file:rounded file:border-0 file:bg-accent-soft file:px-2.5 file:py-1 file:font-semibold file:text-accent' => $type === 'file', 'h-9' => $type !== 'file', 'border-danger' => $error, 'border-line-strong' => ! $error]) }}>
</x-field>
