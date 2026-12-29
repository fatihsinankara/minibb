{{-- options: value => label, or group label => [value => label]. The slot goes before them. --}}
@props(['name', 'label', 'options' => [], 'id' => null, 'value' => null, 'hint' => null, 'bag' => 'default'])

@php
    $id ??= $name;
    $error = $errors->getBag($bag)->first($name);
    $selected = (string) old($name, $value);
@endphp

<x-field :$id :$label :$error :$hint :class="$attributes->get('class')">
    <select id="{{ $id }}" name="{{ $name }}" aria-describedby="{{ $id }}-help" @if ($error) aria-invalid="true" @endif
        {{ $attributes->except('class')->class(['w-full rounded border bg-surface px-2.5 text-base text-ink placeholder:text-muted disabled:bg-sunken disabled:text-muted sm:text-sm h-9', 'border-danger' => $error, 'border-line-strong' => ! $error]) }}>
        {{ $slot }}
        @foreach ($options as $key => $option)
            @if (is_array($option))
                <optgroup label="{{ $key }}">
                    @foreach ($option as $subKey => $subLabel)
                        <option value="{{ $subKey }}" @selected((string) $subKey === $selected)>{{ $subLabel }}</option>
                    @endforeach
                </optgroup>
            @else
                <option value="{{ $key }}" @selected((string) $key === $selected)>{{ $option }}</option>
            @endif
        @endforeach
    </select>
</x-field>
