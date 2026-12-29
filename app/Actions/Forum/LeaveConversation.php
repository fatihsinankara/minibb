<?php

namespace App\Actions\Forum;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LeaveConversation
{
    /** The conversation and its messages are deleted once nobody is left in it. */
    public function handle(User $user, Conversation $conversation): void
    {
        DB::transaction(function () use ($user, $conversation) {
            $locked = Conversation::lockForUpdate()->findOrFail($conversation->id);

            $locked->participants()->updateExistingPivot($user->id, ['left_at' => now()]);

            if (! $locked->participants()->wherePivotNull('left_at')->exists()) {
                $locked->delete();
            }
        }, 3);
    }
}
