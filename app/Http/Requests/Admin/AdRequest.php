<?php

namespace App\Http\Requests\Admin;

use App\Enums\AdPlacement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'position' => $this->input('position') ?? 0,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'placement' => ['required', Rule::enum(AdPlacement::class)],
            // No SVG: it can carry script.
            'image' => [$this->route('ad') ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:1024'],
            'url' => ['required', 'string', 'url:http,https', 'max:2048'],
            'position' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
            // TIMESTAMP columns end in January 2038.
            'starts_at' => ['nullable', 'date', 'before:2038-01-01'],
            'ends_at' => ['nullable', 'date', 'before:2038-01-01', Rule::when($this->filled('starts_at'), ['after:starts_at'])],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => __('admin.name'),
            'placement' => __('admin.placement'),
            'image' => __('admin.image'),
            'url' => __('admin.url'),
            'position' => __('admin.position'),
            'starts_at' => __('admin.starts_at'),
            'ends_at' => __('admin.ends_at'),
        ];
    }
}
