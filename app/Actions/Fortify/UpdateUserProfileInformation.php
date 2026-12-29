<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * Validate and update the given user's profile information.
     *
     * A new address needs the current password, because it can be used to take over the account.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        if (is_string($input['email'] ?? null)) {
            $input['email'] = Str::lower($input['email']);
        }

        $emailChanges = ($input['email'] ?? null) !== $user->email;

        $validated = Validator::make($input, [
            'email' => ['bail', 'required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'bio' => ['nullable', 'string', 'max:500'],
            'current_password' => $emailChanges ? ['required', 'string', 'current_password:web'] : ['exclude'],
        ])->validateWithBag('updateProfileInformation');

        $user->email = $validated['email'];

        if (! $user->isBanned() && array_key_exists('bio', $validated)) {
            $user->bio = $validated['bio'];
        }

        if ($emailChanges) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanges) {
            $user->sendEmailVerificationNotification();
        }
    }
}
