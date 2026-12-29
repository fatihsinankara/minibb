<?php

namespace App\Actions\Forum;

use App\Models\Comment;
use App\Models\Discussion;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UnthankContent
{
    /** Idempotent. Returns the content's thanks count. */
    public function handle(User $user, Discussion|Comment $content): int
    {
        return DB::transaction(function () use ($user, $content) {
            [, $locked] = LockThankable::handle($content);

            $removed = DB::table('thanks')->where([
                'user_id' => $user->id,
                'thankable_type' => $locked->getMorphClass(),
                'thankable_id' => $locked->id,
            ])->delete();

            if ($removed) {
                DB::table($locked->getTable())->where('id', $locked->id)->decrement('thanks_count');
                DB::table('users')->where('id', $locked->user_id)->decrement('thanks_received_count');
            }

            return $locked->thanks_count - $removed;
        }, 5);
    }
}
