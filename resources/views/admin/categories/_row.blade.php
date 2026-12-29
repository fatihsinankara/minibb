<li @class(['flex flex-wrap items-start justify-between gap-2 border-b border-line px-4 py-2.5', 'ml-4 border-l-[3px] border-l-accent' => $child])>
    <div class="min-w-0">
        <p class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.categories.edit', $category) }}" class="font-semibold text-accent wrap-anywhere hover:underline">{{ $category->name }}</a>
            @if ($category->is_staff_only)
                <x-tag>{{ __('admin.staff_only') }}</x-tag>
            @endif
        </p>
        <p class="text-xs text-muted wrap-anywhere">
            /{{ $category->slug }} · {{ __('admin.position') }}: {{ $category->position }} · {{ __('admin.discussions') }}: {{ $category->discussions_count }}
        </p>
    </div>
    <div class="flex flex-wrap items-start gap-2">
        <x-button :href="route('admin.categories.edit', $category)" variant="secondary" size="sm">{{ __('admin.edit') }}<span class="sr-only">: {{ $category->name }}</span></x-button>
        @include('admin._confirm', [
            'action' => route('admin.categories.destroy', $category),
            'label' => __('admin.delete'),
            'name' => $category->name,
            'question' => __('admin.confirm_category_delete', ['name' => $category->name]),
            'confirm' => __('admin.confirm_delete'),
        ])
    </div>
</li>
