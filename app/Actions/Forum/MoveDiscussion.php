<?php

namespace App\Actions\Forum;

use App\Models\Category;
use App\Models\Discussion;
use Illuminate\Support\Facades\DB;

class MoveDiscussion
{
    public function handle(Discussion $discussion, Category $category): void
    {
        DB::transaction(function () use ($discussion, $category) {
            $locked = Discussion::withTrashed()->lockForUpdate()->findOrFail($discussion->id);

            if ($locked->category_id === $category->id) {
                return;
            }

            // A trashed discussion is not counted anywhere, so only its category changes.
            if (! $locked->trashed()) {
                $counts = ['discussions_count' => 1, 'comments_count' => $locked->comments_count];

                DB::table('categories')->where('id', $locked->category_id)->decrementEach($counts);
                DB::table('categories')->where('id', $category->id)->incrementEach($counts);
            }

            $locked->forceFill(['category_id' => $category->id])->save();
        }, 5);
    }
}
