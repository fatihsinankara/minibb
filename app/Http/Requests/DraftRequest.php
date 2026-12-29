<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DraftRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        // Same upper limits as publishing; no minimums, a draft is unfinished.
        [, , , $max, $bytes] = BodyRules::get();

        return [
            'title' => ['nullable', 'required_without:body', 'string', 'max:150'],
            'body' => ['nullable', 'string', $max, $bytes],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'discussion_id' => ['nullable', 'integer', Rule::exists('discussions', 'id')->whereNull('deleted_at')],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['title' => __('forum.title'), 'body' => __('forum.body'), 'category_id' => __('forum.category')];
    }
}
