<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('forum:recount')]
#[Description('Recompute all denormalised forum counters')]
class ForumRecount extends Command
{
    public function handle(): int
    {
        DB::transaction(function () {
            $liveComments = 'from comments where comments.discussion_id = discussions.id and comments.deleted_at is null';

            // Discussions first: the category totals are summed from them.
            DB::update("update discussions set
                comments_count = (select count(*) {$liveComments}),
                last_commenter_id = (select comments.user_id {$liveComments} order by comments.id desc limit 1),
                last_activity_at = coalesce((select comments.created_at {$liveComments} order by comments.id desc limit 1), discussions.created_at),
                thanks_count = (select count(*) from thanks where thankable_type = 'discussion' and thankable_id = discussions.id)");

            DB::update("update comments set thanks_count =
                (select count(*) from thanks where thankable_type = 'comment' and thankable_id = comments.id)");

            $inCategory = 'from discussions where discussions.category_id = categories.id and discussions.deleted_at is null';

            DB::update("update categories set
                discussions_count = (select count(*) {$inCategory}),
                comments_count = (select coalesce(sum(discussions.comments_count), 0) {$inCategory})");

            DB::update("update users set
                discussions_count = (select count(*) from discussions
                    where discussions.user_id = users.id and discussions.deleted_at is null),
                comments_count = (select count(*) from comments
                    join discussions on discussions.id = comments.discussion_id
                    where comments.user_id = users.id and comments.deleted_at is null and discussions.deleted_at is null),
                thanks_received_count =
                    (select count(*) from thanks join discussions on discussions.id = thanks.thankable_id
                        where thanks.thankable_type = 'discussion' and discussions.user_id = users.id
                        and discussions.deleted_at is null)
                    + (select count(*) from thanks join comments on comments.id = thanks.thankable_id
                        join discussions on discussions.id = comments.discussion_id
                        where thanks.thankable_type = 'comment' and comments.user_id = users.id
                        and comments.deleted_at is null and discussions.deleted_at is null)");
        });

        $this->info('Counters recomputed.');

        return self::SUCCESS;
    }
}
