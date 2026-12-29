<?php

namespace App\Actions\Forum;

use App\Models\Comment;
use App\Models\Discussion;
use Illuminate\Support\Facades\DB;

class DeleteComment
{
    public function __construct(private RefreshDiscussionComments $refresh) {}

    public function handle(Comment $comment): void
    {
        DB::transaction(function () use ($comment) {
            $discussion = Discussion::withTrashed()->lockForUpdate()->findOrFail($comment->discussion_id);
            $locked = Comment::withTrashed()->findOrFail($comment->id);

            if ($locked->trashed()) {
                return;
            }

            $locked->delete();
            $this->refresh->handle($discussion);

            // Comments of a trashed discussion are already left out of these totals.
            if (! $discussion->trashed()) {
                DB::table('categories')->where('id', $discussion->category_id)->decrement('comments_count');
                DB::table('users')->where('id', $locked->user_id)->decrementEach([
                    'comments_count' => 1,
                    'thanks_received_count' => $locked->thanks_count,
                ]);
            }
        }, 3);
    }
}
