<?php

namespace App\Actions\Forum;

use App\Models\Comment;
use App\Models\Discussion;
use App\Models\User;
use App\Notifications\ForumNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class ThankContent
{
    /** Idempotent. Returns the content's thanks count. */
    public function handle(User $user, Discussion|Comment $content): int
    {
        return DB::transaction(function () use ($user, $content) {
            [$discussion, $locked] = LockThankable::handle($content);

            // The unique index decides who was first.
            $added = DB::table('thanks')->insertOrIgnore([
                'user_id' => $user->id,
                'thankable_type' => $locked->getMorphClass(),
                'thankable_id' => $locked->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($added) {
                DB::table($locked->getTable())->where('id', $locked->id)->increment('thanks_count');
                DB::table('users')->where('id', $locked->user_id)->increment('thanks_received_count');
                DB::afterCommit(fn () => $this->notify($user, $discussion, $locked));
            }

            return $locked->thanks_count + $added;
        }, 5);
    }

    /** The id is derived from who thanked what, so thanking again never notifies twice. */
    private function notify(User $actor, Discussion $discussion, Discussion|Comment $content): void
    {
        $owner = User::find($content->user_id);

        if (! $owner || $owner->isBanned() || $owner->is($actor)) {
            return;
        }

        $notification = new ForumNotification(
            ForumNotification::THANKS, $actor, $discussion, $content instanceof Comment ? $content : null,
        );
        $notification->id = Uuid::uuid5(Uuid::NAMESPACE_URL, "thanks:{$actor->id}:{$content->getMorphClass()}:{$content->id}")->toString();

        if ($owner->notifications()->whereKey($notification->id)->exists()) {
            return;
        }

        try {
            $owner->notify($notification);
        } catch (UniqueConstraintViolationException) {
            // A concurrent request already sent it.
        }
    }
}
