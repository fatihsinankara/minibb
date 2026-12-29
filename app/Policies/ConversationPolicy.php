<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ConversationPolicy
{
    /** Only participants who have not left. Everyone else, admins included, gets a 404. */
    public function view(User $user, Conversation $conversation): Response
    {
        return $conversation->participants()->whereKey($user->id)->wherePivotNull('left_at')->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(User $user): Response
    {
        return DiscussionPolicy::participation($user);
    }

    public function reply(User $user, Conversation $conversation): Response
    {
        $view = $this->view($user, $conversation);

        if ($view->denied()) {
            return $view;
        }

        if ($conversation->participants()->whereKeyNot($user->id)->whereNotNull('users.banned_at')->exists()) {
            return Response::deny(__('messages.other_banned'));
        }

        return DiscussionPolicy::participation($user);
    }
}
