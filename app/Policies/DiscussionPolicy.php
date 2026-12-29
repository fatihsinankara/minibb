<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\Discussion;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class DiscussionPolicy
{
    public function view(?User $user, Discussion $discussion): Response
    {
        return ! $discussion->trashed() || $user?->canModerate() ? Response::allow() : Response::denyAsNotFound();
    }

    public function create(User $user, ?Category $category = null): Response
    {
        if ($category?->is_staff_only && ! $user->isStaff()) {
            return Response::deny(__('forum.category_not_allowed'));
        }

        return self::participation($user);
    }

    public function reply(User $user, Discussion $discussion): Response
    {
        if ($discussion->trashed()) {
            return $user->canModerate() ? Response::deny() : Response::denyAsNotFound();
        }

        if ($discussion->isLocked() && ! $user->isStaff()) {
            return Response::deny(__('forum.locked'));
        }

        return self::participation($user);
    }

    public function thank(User $user, Discussion $discussion): Response
    {
        if ($discussion->trashed()) {
            return Response::denyAsNotFound();
        }

        return $discussion->user_id === $user->id ? Response::deny(__('community.own_content')) : self::participation($user);
    }

    public function report(User $user, Discussion $discussion): Response
    {
        return $this->thank($user, $discussion);
    }

    public function update(User $user, Discussion $discussion): Response
    {
        if (! $user->isStaff()) {
            if ($discussion->user_id !== $user->id) {
                return Response::deny();
            }

            if ($discussion->isLocked()) {
                return Response::deny(__('forum.locked'));
            }
        }

        return self::participation($user);
    }

    public function delete(User $user, Discussion $discussion): Response
    {
        return self::moderation($user);
    }

    public function restore(User $user, Discussion $discussion): Response
    {
        return self::moderation($user);
    }

    public function pin(User $user, Discussion $discussion): Response
    {
        return self::moderation($user);
    }

    public function lock(User $user, Discussion $discussion): Response
    {
        return self::moderation($user);
    }

    public function move(User $user, Discussion $discussion): Response
    {
        return self::moderation($user);
    }

    /** Every content write needs a verified, unbanned account. */
    public static function participation(User $user): Response
    {
        if ($user->canParticipate()) {
            return Response::allow();
        }

        return Response::deny(__($user->isBanned() ? 'forum.banned' : 'forum.must_verify'));
    }

    private static function moderation(User $user): Response
    {
        return $user->isStaff() ? self::participation($user) : Response::deny();
    }
}
