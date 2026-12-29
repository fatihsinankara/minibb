<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class MessageRequest extends FormRequest
{
    use ThrottlesUser;

    public function authorize(): Response
    {
        return Gate::inspect('reply', $this->route('conversation'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['body' => ['required', 'string', 'min:2', 'max:10000']];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['body' => __('messages.body')];
    }

    protected function passedValidation(): void
    {
        $this->throttle('messages', 20, 600);
    }
}
