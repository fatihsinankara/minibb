<?php

namespace App\Actions\Forum;

use App\Models\Discussion;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class UpdateDiscussion
{
    /** @param array{title: string, body: string} $data */
    public function handle(Discussion $discussion, User $actor, array $data): Discussion
    {
        return DB::transaction(function () use ($discussion, $actor, $data) {
            $locked = Discussion::lockForUpdate()->findOrFail($discussion->id);

            if ($locked->isLocked() && ! $actor->isStaff()) {
                throw new AuthorizationException(__('forum.locked'));
            }

            $locked->fill(['title' => $data['title'], 'body' => $data['body']]);

            if ($locked->isDirty()) {
                $locked->forceFill(['edited_at' => now()])->save();
            }

            return $locked;
        }, 5);
    }
}
