<x-layout :title="__('admin.ads')" :sidebar="false" :breadcrumbs="[[__('ui.nav.admin'), route('admin.dashboard')], [__('admin.ads'), null]]">
    @include('admin._nav')
    <x-page-header :title="__('admin.ads')">
        <x-button :href="route('admin.ads.create')">{{ __('admin.new_ad') }}</x-button>
    </x-page-header>

    @if ($ads->isEmpty())
        <x-empty-state icon="photo" :title="__('admin.no_ads')" />
    @else
        <ul>
            @foreach ($ads as $ad)
                <li class="flex flex-wrap items-start gap-3 border-b border-line px-4 py-3">
                    <img src="{{ Storage::disk('public')->url($ad->image_path) }}" alt="" loading="lazy" class="h-14 w-24 shrink-0 rounded border border-line object-contain">
                    <div class="min-w-0 flex-1 basis-48">
                        <p class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.ads.edit', $ad) }}" class="font-semibold text-accent wrap-anywhere hover:underline">{{ $ad->name }}</a>
                            @if (! $ad->is_active)
                                <x-tag>{{ __('admin.passive') }}</x-tag>
                            @elseif ($ad->ends_at?->isPast())
                                <x-tag tone="danger">{{ __('admin.expired') }}</x-tag>
                            @elseif ($ad->starts_at?->isFuture())
                                <x-tag>{{ __('admin.scheduled') }}</x-tag>
                            @else
                                <x-tag tone="success">{{ __('admin.running') }}</x-tag>
                            @endif
                        </p>
                        <p class="text-xs text-muted">
                            {{ $ad->placement->label() }} · {{ __('admin.position') }}: {{ $ad->position }}
                            @foreach (['starts_at', 'ends_at'] as $field)
                                @if ($ad->{$field})
                                    · {{ __("admin.$field") }}: {{ $ad->{$field}->isoFormat('D MMM YYYY HH:mm') }}
                                @endif
                            @endforeach
                        </p>
                        <p class="text-xs text-muted break-all">{{ $ad->url }}</p>
                    </div>
                    <div class="flex flex-wrap items-start gap-2">
                        <x-button :href="route('admin.ads.edit', $ad)" variant="secondary" size="sm">{{ __('admin.edit') }}<span class="sr-only">: {{ $ad->name }}</span></x-button>
                        @include('admin._confirm', [
                            'action' => route('admin.ads.destroy', $ad),
                            'label' => __('admin.delete'),
                            'name' => $ad->name,
                            'question' => __('admin.confirm_ad_delete', ['name' => $ad->name]),
                            'confirm' => __('admin.confirm_delete'),
                        ])
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-layout>
