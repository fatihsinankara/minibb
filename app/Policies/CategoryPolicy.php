<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class CategoryPolicy
{
    /** Admin only. */
    public function manage(User $user): Response
    {
        return $user->isAdmin() ? DiscussionPolicy::participation($user) : Response::deny();
    }
}
