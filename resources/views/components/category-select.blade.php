{{-- Categories from Category::tree(). Ones the member may not post in stay visible but disabled. --}}
@props(['categories', 'label', 'value' => null, 'name' => 'category_id', 'id' => null])

@php
    $selected = (string) old($name, $value);
    $staff = auth()->user()->isStaff();
@endphp

<x-select :$name :$label :$id {{ $attributes }}>
    <option value="">{{ __('forum.category_pick') }}</option>
    @foreach ($categories as $category)
        <option value="{{ $category->id }}" @selected((string) $category->id === $selected) @disabled($category->is_staff_only && ! $staff)>{{ $category->name }}</option>
        @foreach ($category->children as $child)
            <option value="{{ $child->id }}" @selected((string) $child->id === $selected)>&nbsp;&nbsp;&nbsp;{{ $child->name }}</option>
        @endforeach
    @endforeach
</x-select>
