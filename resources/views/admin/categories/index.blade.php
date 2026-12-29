<x-layout :title="__('admin.categories')" :sidebar="false" :breadcrumbs="[[__('ui.nav.admin'), route('admin.dashboard')], [__('admin.categories'), null]]">
    @include('admin._nav')
    <x-page-header :title="__('admin.categories')">
        <x-button :href="route('admin.categories.create')">{{ __('admin.new_category') }}</x-button>
    </x-page-header>

    @error('category')
        <p role="alert" class="border-b border-line bg-danger-soft px-4 py-2.5 text-danger">{{ $message }}</p>
    @enderror

    @if ($categories->isEmpty())
        <x-empty-state icon="folder" :title="__('admin.no_categories')" />
    @else
        <ul>
            @foreach ($categories as $category)
                @include('admin.categories._row', ['child' => false])
                @foreach ($category->children as $subcategory)
                    @include('admin.categories._row', ['category' => $subcategory, 'child' => true])
                @endforeach
            @endforeach
        </ul>
    @endif
</x-layout>
