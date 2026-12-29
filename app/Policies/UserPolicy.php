<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    /** Access to the admin area shared by moderators and admins. */
    public function staff(User $user): Response
    {
        return $user->isStaff() ? DiscussionPolicy::participation($user) : Response::deny();
    }

    /** Ban and unban: never yourself or an admin; moderators only members. */
    public function ban(User $user, User $target): Response
    {
        if ($user->is($target) || $target->isAdmin() || (! $user->isAdmin() && $target->isStaff())) {
            return Response::deny();
        }

        return $this->staff($user);
    }

    public function changeRole(User $user, User $target): Response
    {
        return $user->isAdmin() && ! $user->is($target) ? $this->staff($user) : Response::deny();
    }

    public function removeAvatar(User $user, User $target): Response
    {
        return ! $user->isAdmin() && $target->isStaff() && ! $user->is($target)
            ? Response::deny()
            : $this->staff($user);
    }
}
