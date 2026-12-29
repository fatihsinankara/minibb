<?php

namespace App\Actions\Forum;

use App\Models\Comment;
use App\Models\Discussion;

class LockThankable
{
    /**
     * Lock the discussion first (the order every forum action uses), then the comment.
     * Aborts with 404 if either was deleted in the meantime.
     *
     * @return array{Discussion, Discussion|Comment}
     */
    public static function handle(Discussion|Comment $content): array
    {
        $discussion = Discussion::lockForUpdate()
            ->findOrFail($content instanceof Comment ? $content->discussion_id : $content->id);

        return [$discussion, $content instanceof Comment ? Comment::lockForUpdate()->findOrFail($content->id) : $discussion];
    }
}
