<x-layout :title="__('ui.nav.categories')" :breadcrumbs="[[__('ui.nav.categories'), null]]">
    <x-page-header :title="__('ui.nav.categories')" />

    @if ($categories->isEmpty())
        <x-empty-state icon="list" :title="__('forum.no_categories')" />
    @else
        <ul class="divide-y divide-line">
            @foreach ($categories as $category)
                <li>
                    @include('categories._row')
                    @if ($category->children->isNotEmpty())
                        <ul class="mb-3 ml-4 divide-y divide-line border-l-3 border-accent sm:ml-8">
                            @foreach ($category->children as $child)
                                <li>@include('categories._row', ['category' => $child])</li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</x-layout>
