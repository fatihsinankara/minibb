<?php

namespace App\Actions\Forum;

use App\Models\Comment;
use App\Models\Discussion;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class CreateComment
{
    public function __construct(private NotifyAboutPost $notify) {}

    /** @param array{body: string} $data */
    public function handle(User $user, Discussion $discussion, array $data): Comment
    {
        return DB::transaction(function () use ($user, $discussion, $data) {
            $locked = Discussion::lockForUpdate()->findOrFail($discussion->id);

            if ($locked->isLocked() && ! $user->isStaff()) {
                throw new AuthorizationException(__('forum.locked'));
            }

            $comment = new Comment(['body' => $data['body']]);
            $comment->forceFill(['discussion_id' => $locked->id, 'user_id' => $user->id])->save();

            $locked->forceFill([
                'comments_count' => $locked->comments_count + 1,
                'last_commenter_id' => $user->id,
                'last_activity_at' => $comment->created_at,
            ])->save();

            DB::table('categories')->where('id', $locked->category_id)->increment('comments_count');
            DB::table('users')->where('id', $user->id)->increment('comments_count');

            DB::afterCommit(fn () => $this->notify->handle($user, $locked, $comment));

            return $comment->setRelation('discussion', $locked);
        }, 3);
    }
}
