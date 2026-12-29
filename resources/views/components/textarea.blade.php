@props(['name', 'label', 'id' => null, 'value' => null, 'hint' => null, 'bag' => 'default', 'rows' => 4])

@php
    $id ??= $name;
    $error = $errors->getBag($bag)->first($name);
@endphp

<x-field :$id :$label :$error :$hint :class="$attributes->get('class')">
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" aria-describedby="{{ $id }}-help" @if ($error) aria-invalid="true" @endif
        {{ $attributes->except('class')->class(['w-full rounded border bg-surface px-2.5 text-base text-ink placeholder:text-muted disabled:bg-sunken disabled:text-muted sm:text-sm block py-2', 'border-danger' => $error, 'border-line-strong' => ! $error]) }}>{{ old($name, $value) }}</textarea>
</x-field>
