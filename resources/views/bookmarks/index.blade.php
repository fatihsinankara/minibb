<x-layout :title="__('community.bookmarks')" :breadcrumbs="[[__('community.bookmarks'), null]]">
    <x-page-header :title="__('community.bookmarks')" />

    <x-discussion-list :$discussions>
        <x-empty-state icon="bookmark" :title="__('community.no_bookmarks')">{{ __('community.no_bookmarks_hint') }}</x-empty-state>
    </x-discussion-list>
</x-layout>
