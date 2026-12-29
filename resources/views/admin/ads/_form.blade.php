<div class="max-w-xl space-y-4 px-4 py-4">
    <x-input name="name" :label="__('admin.name')" :value="$ad->name" maxlength="100" required />
    <x-select name="placement" :label="__('admin.placement')" :value="$ad->placement?->value" :options="collect($placements)->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all()" />

    @if ($ad->image_path)
        <figure>
            <figcaption class="mb-1 font-semibold">{{ __('admin.current_image') }}</figcaption>
            <img src="{{ Storage::disk('public')->url($ad->image_path) }}" alt="{{ $ad->name }}" class="max-h-64 max-w-full rounded border border-line">
        </figure>
    @endif
    <x-input name="image" type="file" :label="__($ad->image_path ? 'admin.new_image' : 'admin.image')" accept=".jpg,.jpeg,.png,.webp,.gif"
        :hint="__($ad->image_path ? 'admin.image_keep_hint' : 'admin.image_hint')" :required="! $ad->image_path" />

    <x-input name="url" type="url" :label="__('admin.url')" :value="$ad->url" maxlength="2048" placeholder="https://" required />
    <x-input name="position" type="number" min="0" max="9999" :label="__('admin.position')" :value="$ad->position" :hint="__('admin.position_hint')" />
    <x-checkbox name="is_active" :label="__('admin.active')" :checked="$ad->is_active" />
    <div class="grid gap-4 sm:grid-cols-2">
        @foreach (['starts_at', 'ends_at'] as $field)
            <x-input :name="$field" type="datetime-local" :label="__('admin.'.$field)" :value="$ad->{$field}?->format('Y-m-d\TH:i')" :hint="__('admin.time_hint')" />
        @endforeach
    </div>
    <div class="flex flex-wrap gap-2">
        <x-button>{{ __('admin.save') }}</x-button>
        <x-button :href="route('admin.ads.index')" variant="quiet">{{ __('admin.cancel') }}</x-button>
    </div>
</div>
