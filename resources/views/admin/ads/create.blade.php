<x-layout :title="__('admin.new_ad')" :sidebar="false" :breadcrumbs="[[__('ui.nav.admin'), route('admin.dashboard')], [__('admin.ads'), route('admin.ads.index')], [__('admin.new_ad'), null]]">
    @include('admin._nav')
    <x-page-header :title="__('admin.new_ad')" />

    <form method="POST" action="{{ route('admin.ads.store') }}" enctype="multipart/form-data">
        @csrf
        @include('admin.ads._form')
    </form>
</x-layout>
