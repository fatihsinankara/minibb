<x-layout :title="__('admin.edit_ad')" :sidebar="false" :breadcrumbs="[[__('ui.nav.admin'), route('admin.dashboard')], [__('admin.ads'), route('admin.ads.index')], [$ad->name, null]]">
    @include('admin._nav')
    <x-page-header :title="__('admin.edit_ad')" :intro="$ad->name" />

    <form method="POST" action="{{ route('admin.ads.update', $ad) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.ads._form')
    </form>

    <div class="border-t border-line px-4 py-3">
        @include('admin._confirm', [
            'action' => route('admin.ads.destroy', $ad),
            'label' => __('admin.delete_ad'),
            'question' => __('admin.confirm_ad_delete', ['name' => $ad->name]),
            'confirm' => __('admin.confirm_delete'),
        ])
    </div>
</x-layout>
