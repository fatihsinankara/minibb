<?php

namespace App\Actions\Forum;

use App\Models\Category;
use App\Models\Discussion;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateDiscussion
{
    public function __construct(private NotifyAboutPost $notify) {}

    /** @param array{title: string, body: string} $data */
    public function handle(User $user, Category $category, array $data): Discussion
    {
        return DB::transaction(function () use ($user, $category, $data) {
            $discussion = new Discussion(['title' => $data['title'], 'body' => $data['body']]);
            $discussion->forceFill(['user_id' => $user->id, 'category_id' => $category->id])->save();

            DB::table('categories')->where('id', $category->id)->increment('discussions_count');
            DB::table('users')->where('id', $user->id)->increment('discussions_count');

            DB::afterCommit(fn () => $this->notify->handle($user, $discussion));

            return $discussion;
        }, 3);
    }
}
