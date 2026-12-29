<?php

namespace App\Actions\Forum;

use App\Models\Discussion;
use Illuminate\Support\Facades\DB;

class DeleteDiscussion
{
    /** Soft deletes. Comments stay in place but stop counting until the discussion is restored. */
    public function handle(Discussion $discussion): void
    {
        DB::transaction(function () use ($discussion) {
            $locked = Discussion::withTrashed()->lockForUpdate()->findOrFail($discussion->id);

            if ($locked->trashed()) {
                return;
            }

            $locked->delete();

            DB::table('categories')->where('id', $locked->category_id)->decrementEach([
                'discussions_count' => 1,
                'comments_count' => $locked->comments_count,
            ]);
            DB::table('users')->where('id', $locked->user_id)->decrementEach([
                'discussions_count' => 1,
                'thanks_received_count' => $locked->thanks_count,
            ]);

            foreach ($locked->comments()->toBase()->selectRaw('user_id, count(*) as total, sum(thanks_count) as thanks')->groupBy('user_id')->get() as $row) {
                DB::table('users')->where('id', $row->user_id)->decrementEach([
                    'comments_count' => (int) $row->total,
                    'thanks_received_count' => (int) $row->thanks,
                ]);
            }
        }, 3);
    }
}
