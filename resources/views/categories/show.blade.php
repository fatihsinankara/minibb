@php
    $breadcrumbs = [[__('ui.nav.categories'), route('categories.index')]];

    if ($category->parent) {
        $breadcrumbs[] = [$category->parent->name, route('categories.show', $category->parent)];
    }

    $breadcrumbs[] = [$category->name, null];
@endphp

<x-layout :title="$category->name" :description="$category->description" :$breadcrumbs>
    <x-page-header :title="$category->name" :intro="$category->description">
        @can('create', [App\Models\Discussion::class, $category])
            <x-button :href="route('discussions.create', ['kategori' => $category->slug])" size="sm">{{ __('forum.new_discussion') }}</x-button>
        @endcan
    </x-page-header>

    @if ($category->children->isNotEmpty())
        <nav aria-label="{{ __('forum.subcategories') }}" class="flex flex-wrap gap-x-4 gap-y-1 border-b border-line bg-sunken px-4 py-2">
            @foreach ($category->children as $child)
                <a href="{{ route('categories.show', $child) }}" class="text-accent hover:underline">{{ $child->name }}</a>
            @endforeach
        </nav>
    @endif

    <x-discussion-list :$discussions>
        <x-empty-state icon="message" :title="__('forum.no_discussions')">
            @can('create', [App\Models\Discussion::class, $category]) {{ __('forum.no_discussions_hint') }} @endcan
        </x-empty-state>
    </x-discussion-list>
</x-layout>
