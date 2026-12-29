<?php

namespace App\Http\Requests;

use App\Models\Category;
use App\Models\Discussion;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreDiscussionRequest extends FormRequest
{
    use ThrottlesUser;

    public function authorize(): Response
    {
        return Gate::inspect('create', Discussion::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'body' => BodyRules::get(),
            'category_id' => ['bail', 'required', 'integer', 'exists:categories,id', function (string $attribute, mixed $value, Closure $fail): void {
                if (Gate::denies('create', [Discussion::class, Category::find($value)])) {
                    $fail(__('forum.category_not_allowed'));
                }
            }],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['title' => __('forum.title'), 'body' => __('forum.body'), 'category_id' => __('forum.category')];
    }

    protected function passedValidation(): void
    {
        $this->throttle('discussions', 5, 600);
    }
}
