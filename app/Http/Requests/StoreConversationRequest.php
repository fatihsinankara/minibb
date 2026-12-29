<?php

namespace App\Http\Requests;

use App\Models\Conversation;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreConversationRequest extends FormRequest
{
    use ThrottlesUser;

    private ?User $recipient = null;

    public function authorize(): Response
    {
        return Gate::inspect('create', Conversation::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'recipient' => ['bail', 'required', 'string', 'max:255', function (string $attribute, mixed $value, Closure $fail): void {
                $this->recipient = User::where('username', $value)->first();

                if ($this->recipient === null) {
                    $fail(__('messages.recipient_not_found'));
                } elseif ($this->recipient->is($this->user())) {
                    $fail(__('messages.recipient_self'));
                } elseif ($this->recipient->isBanned()) {
                    $fail(__('messages.recipient_banned'));
                }
            }],
            'subject' => ['required', 'string', 'min:3', 'max:150'],
            'body' => ['required', 'string', 'min:2', 'max:10000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['recipient' => __('messages.recipient'), 'subject' => __('messages.subject'), 'body' => __('messages.body')];
    }

    public function recipient(): User
    {
        return $this->recipient;
    }

    protected function passedValidation(): void
    {
        $this->throttle('conversations', 5, 600);
    }
}
