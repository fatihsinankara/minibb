<x-layout :title="__('admin.new_category')" :sidebar="false" :breadcrumbs="[[__('ui.nav.admin'), route('admin.dashboard')], [__('admin.categories'), route('admin.categories.index')], [__('admin.new_category'), null]]">
    @include('admin._nav')
    <x-page-header :title="__('admin.new_category')" />

    <form method="POST" action="{{ route('admin.categories.store') }}">
        @csrf
        @include('admin.categories._form')
    </form>
</x-layout>
