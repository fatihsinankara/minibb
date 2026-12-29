<?php

namespace App\Actions\Forum;

use App\Models\Comment;
use App\Models\Discussion;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportContent
{
    /** One open report per user and item. */
    public function handle(User $user, Discussion|Comment $content, string $reason): Report
    {
        return DB::transaction(function () use ($user, $content, $reason) {
            // Serialises this user's reports, so two requests cannot both pass the check.
            DB::table('users')->where('id', $user->id)->lockForUpdate()->value('id');

            if ($content->reports()->where('user_id', $user->id)->whereNull('resolved_at')->exists()) {
                throw ValidationException::withMessages(['reason' => __('community.already_reported')]);
            }

            return $content->reports()->create(['user_id' => $user->id, 'reason' => $reason]);
        }, 3);
    }
}
