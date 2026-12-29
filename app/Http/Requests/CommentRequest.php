<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** New comments (route has a discussion) and edits (route has a comment). */
class CommentRequest extends FormRequest
{
    use ThrottlesUser;

    public function authorize(): Response
    {
        return $this->route('comment')
            ? Gate::inspect('update', $this->route('comment'))
            : Gate::inspect('reply', $this->route('discussion'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['body' => BodyRules::get()];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['body' => __('forum.body')];
    }

    protected function passedValidation(): void
    {
        $this->route('comment')
            ? $this->throttle('edits', 20, 60)
            : $this->throttle('comments', 10, 60);
    }
}
