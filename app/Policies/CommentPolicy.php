<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Discussion;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CommentPolicy
{
    public function thank(User $user, Comment $comment): Response
    {
        if ($comment->trashed() || $this->discussion($comment)->trashed()) {
            return Response::denyAsNotFound();
        }

        return $comment->user_id === $user->id
            ? Response::deny(__('community.own_content'))
            : DiscussionPolicy::participation($user);
    }

    public function report(User $user, Comment $comment): Response
    {
        return $this->thank($user, $comment);
    }

    public function update(User $user, Comment $comment): Response
    {
        if (! $user->canModerate()) {
            $discussion = $this->discussion($comment);

            if ($discussion->trashed()) {
                return Response::denyAsNotFound();
            }

            if ($comment->user_id !== $user->id) {
                return Response::deny();
            }

            if ($discussion->isLocked()) {
                return Response::deny(__('forum.locked'));
            }
        }

        return DiscussionPolicy::participation($user);
    }

    public function delete(User $user, Comment $comment): Response
    {
        if (! $user->canModerate()) {
            $discussion = $this->discussion($comment);

            if ($discussion->trashed()) {
                return Response::denyAsNotFound();
            }

            if ($comment->user_id !== $user->id) {
                return Response::deny();
            }

            if ($discussion->isLocked()) {
                return Response::deny(__('forum.locked'));
            }
        }

        return DiscussionPolicy::participation($user);
    }

    public function restore(User $user, Comment $comment): Response
    {
        return $user->isStaff() ? DiscussionPolicy::participation($user) : Response::deny();
    }

    /** Preload `discussion` (with trashed) when checking many comments. */
    private function discussion(Comment $comment): Discussion
    {
        if (! $comment->relationLoaded('discussion') || $comment->getRelation('discussion') === null) {
            $comment->load(['discussion' => fn ($query) => $query->withTrashed()]);
        }

        return $comment->discussion;
    }
}
