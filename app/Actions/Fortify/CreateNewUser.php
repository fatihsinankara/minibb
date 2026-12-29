<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /** Names that could be mistaken for the forum itself or its staff. */
    private const RESERVED_USERNAMES = [
        'admin', 'administrator', 'yonetici', 'yonetim', 'moderator', 'mod', 'sistem', 'system',
        'root', 'destek', 'support', 'minibb', 'anonim', 'misafir', 'guest', 'staff',
    ];

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        if (is_string($input['email'] ?? null)) {
            $input['email'] = Str::lower($input['email']);
        }

        $validated = Validator::make($input, [
            'username' => ['bail', 'required', 'string', 'min:3', 'max:20', 'regex:/\A[A-Za-z0-9_-]+\z/', $this->availableUsername(...)],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => $this->passwordRules(),
        ])->validate();

        // Everything written before the account existed counts as read.
        $user = (new User($validated))->forceFill(['all_read_at' => now()]);
        $user->save();

        return $user;
    }

    private function availableUsername(string $attribute, string $value, Closure $fail): void
    {
        $username = Str::lower($value);

        if (in_array($username, self::RESERVED_USERNAMES, true)) {
            $fail('account.username_reserved')->translate();
        } elseif (User::whereRaw('lower(username) = ?', [$username])->exists()) {
            $fail('validation.unique')->translate();
        }
    }
}
