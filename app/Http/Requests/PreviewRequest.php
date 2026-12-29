<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PreviewRequest extends FormRequest
{
    use ThrottlesUser;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['body' => ['present', 'nullable', 'string', 'max:20000']];
    }

    protected function passedValidation(): void
    {
        $this->throttle('preview', 60, 60);
    }
}
