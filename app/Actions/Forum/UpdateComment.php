<?php

namespace App\Actions\Forum;

use App\Models\Comment;
use App\Models\Discussion;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class UpdateComment
{
    /** @param array{body: string} $data */
    public function handle(Comment $comment, User $actor, array $data): Comment
    {
        return DB::transaction(function () use ($comment, $actor, $data) {
            $discussion = Discussion::withTrashed()->lockForUpdate()->findOrFail($comment->discussion_id);

            if ($discussion->isLocked() && ! $actor->isStaff()) {
                throw new AuthorizationException(__('forum.locked'));
            }

            $locked = Comment::findOrFail($comment->id)->fill(['body' => $data['body']]);

            if ($locked->isDirty()) {
                $locked->forceFill(['edited_at' => now()])->save();
            }

            return $locked;
        }, 5);
    }
}
