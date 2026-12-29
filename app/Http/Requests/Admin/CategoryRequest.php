<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug($this->string('slug')->toString() ?: $this->string('name')->toString()),
            'position' => $this->input('position') ?? 0,
            'is_staff_only' => $this->boolean('is_staff_only'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Category|null $category */
        $category = $this->route('category');

        return [
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'string', 'max:100', Rule::unique('categories', 'slug')->ignore($category)],
            'description' => ['nullable', 'string', 'max:255'],
            'parent_id' => ['bail', 'nullable', 'integer', function (string $attribute, mixed $value, Closure $fail) use ($category): void {
                $parent = Category::find($value);

                // Two levels only, which also rules out cycles.
                if ($parent === null || $parent->parent_id !== null || $parent->is($category)) {
                    $fail(__('admin.parent_invalid'));
                } elseif ($category?->children()->exists()) {
                    $fail(__('admin.parent_has_children'));
                }
            }],
            'position' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_staff_only' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => __('admin.name'),
            'slug' => __('admin.slug'),
            'description' => __('admin.description'),
            'parent_id' => __('admin.parent'),
            'position' => __('admin.position'),
        ];
    }
}
