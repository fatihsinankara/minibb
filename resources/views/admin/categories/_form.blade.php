<div class="max-w-xl space-y-4 px-4 py-4">
    <x-input name="name" :label="__('admin.name')" :value="$category->name" maxlength="80" required />
    <x-input name="slug" :label="__('admin.slug')" :value="$category->slug" maxlength="100" :hint="__('admin.slug_hint')" />
    <x-textarea name="description" :label="__('admin.description')" :value="$category->description" maxlength="255" rows="2" />
    <x-select name="parent_id" :label="__('admin.parent')" :value="$category->parent_id" :options="$parents->pluck('name', 'id')->all()">
        <option value="">{{ __('admin.no_parent') }}</option>
    </x-select>
    <x-input name="position" type="number" min="0" max="9999" :label="__('admin.position')" :value="$category->position" :hint="__('admin.position_hint')" />
    <x-checkbox name="is_staff_only" :label="__('admin.staff_only_label')" :checked="$category->is_staff_only" />
    <div class="flex flex-wrap gap-2">
        <x-button>{{ __('admin.save') }}</x-button>
        <x-button :href="route('admin.categories.index')" variant="quiet">{{ __('admin.cancel') }}</x-button>
    </div>
</div>
