<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Forum\MoveDiscussion;
use App\Actions\Forum\RestoreComment;
use App\Actions\Forum\RestoreDiscussion;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Discussion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ModerationController extends Controller
{
    public function pin(Discussion $discussion): RedirectResponse
    {
        return $this->mark('pin', $discussion, 'pinned_at', now(), 'admin.pinned');
    }

    public function unpin(Discussion $discussion): RedirectResponse
    {
        return $this->mark('pin', $discussion, 'pinned_at', null, 'admin.unpinned');
    }

    public function lock(Discussion $discussion): RedirectResponse
    {
        return $this->mark('lock', $discussion, 'locked_at', now(), 'admin.locked');
    }

    public function unlock(Discussion $discussion): RedirectResponse
    {
        return $this->mark('lock', $discussion, 'locked_at', null, 'admin.unlocked');
    }

    public function move(Request $request, Discussion $discussion, MoveDiscussion $move): RedirectResponse
    {
        Gate::authorize('move', $discussion);

        $data = $request->validate(
            ['category_id' => ['bail', 'required', 'integer', 'exists:categories,id']],
            attributes: ['category_id' => __('admin.category')],
        );

        $move->handle($discussion, Category::findOrFail($data['category_id']));

        return back()->with('status', __('admin.moved'));
    }

    public function restore(Discussion $discussion, RestoreDiscussion $restore): RedirectResponse
    {
        Gate::authorize('restore', $discussion);

        $restore->handle($discussion);

        return back()->with('status', __('admin.discussion_restored'));
    }

    public function restoreComment(Comment $comment, RestoreComment $restore): RedirectResponse
    {
        Gate::authorize('restore', $comment);

        $restore->handle($comment);

        return back()->with('status', __('admin.comment_restored'));
    }

    private function mark(string $ability, Discussion $discussion, string $column, mixed $value, string $status): RedirectResponse
    {
        Gate::authorize($ability, $discussion);

        // Pinning or locking again keeps the original time.
        if ($value === null || $discussion->{$column} === null) {
            $discussion->forceFill([$column => $value])->save();
        }

        return back()->with('status', __($status));
    }
}
