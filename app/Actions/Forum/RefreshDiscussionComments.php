<?php

namespace App\Actions\Forum;

use App\Models\Discussion;

class RefreshDiscussionComments
{
    /** Recompute a discussion's comment summary. The caller holds the row lock. */
    public function handle(Discussion $discussion): void
    {
        $last = $discussion->comments()->latest('id')->first(['id', 'user_id', 'created_at']);

        $discussion->forceFill([
            'comments_count' => $discussion->comments()->count(),
            'last_commenter_id' => $last?->user_id,
            'last_activity_at' => $last->created_at ?? $discussion->created_at,
        ])->save();
    }
}
