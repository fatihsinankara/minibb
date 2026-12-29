@props(['placement'])

@php($ads = \App\Support\LayoutData::ads(\App\Enums\AdPlacement::from($placement)))

@if ($ads->isNotEmpty())
    <div role="complementary" aria-label="{{ __('ui.sponsored') }}" {{ $attributes->class('flex flex-wrap gap-3') }}>
        @foreach ($ads as $ad)
            <a href="{{ $ad->url }}" target="_blank" rel="sponsored noopener">
                <img src="{{ Storage::disk('public')->url($ad->image_path) }}" alt="{{ $ad->name }}" loading="lazy" class="h-auto max-w-full rounded">
            </a>
        @endforeach
    </div>
@endif
