<x-layout :title="__('admin.edit_category')" :sidebar="false" :breadcrumbs="[[__('ui.nav.admin'), route('admin.dashboard')], [__('admin.categories'), route('admin.categories.index')], [$category->name, null]]">
    @include('admin._nav')
    <x-page-header :title="__('admin.edit_category')" :intro="$category->name" />

    @error('category')
        <p role="alert" class="border-b border-line bg-danger-soft px-4 py-2.5 text-danger">{{ $message }}</p>
    @enderror

    <form method="POST" action="{{ route('admin.categories.update', $category) }}">
        @csrf
        @method('PUT')
        @include('admin.categories._form')
    </form>

    <div class="border-t border-line px-4 py-3">
        @include('admin._confirm', [
            'action' => route('admin.categories.destroy', $category),
            'label' => __('admin.delete_category'),
            'question' => __('admin.confirm_category_delete', ['name' => $category->name]),
            'confirm' => __('admin.confirm_delete'),
        ])
    </div>
</x-layout>
