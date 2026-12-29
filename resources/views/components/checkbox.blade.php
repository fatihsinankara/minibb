@props(['name', 'label', 'id' => null, 'checked' => false])

<label {{ $attributes->only('class')->class('flex w-fit items-center gap-2') }}>
    <input id="{{ $id ?? $name }}" type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked)) {{ $attributes->except('class')->class('size-4 accent-accent') }}>
    {{ $label }}
</label>
