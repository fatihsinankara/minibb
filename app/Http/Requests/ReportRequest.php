<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ReportRequest extends FormRequest
{
    use ThrottlesUser;

    public function authorize(): Response
    {
        return Gate::inspect('report', $this->route('comment') ?? $this->route('discussion'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:3', 'max:500']];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['reason' => __('community.reason')];
    }

    protected function passedValidation(): void
    {
        $this->throttle('reports', 5, 600, 'reason');
    }
}
