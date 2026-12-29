<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateDiscussionRequest extends FormRequest
{
    use ThrottlesUser;

    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('discussion'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'body' => BodyRules::get(),
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['title' => __('forum.title'), 'body' => __('forum.body')];
    }

    protected function passedValidation(): void
    {
        $this->throttle('edits', 20, 60);
    }
}
