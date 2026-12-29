<?php

namespace App\Http\Controllers;

use App\Actions\Forum\CreateComment;
use App\Actions\Forum\DeleteComment;
use App\Actions\Forum\UpdateComment;
use App\Http\Requests\CommentRequest;
use App\Models\Comment;
use App\Models\Discussion;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function store(CommentRequest $request, Discussion $discussion, CreateComment $create): RedirectResponse
    {
        $comment = $create->handle($request->user(), $discussion, $request->validated());

        if ($request->integer('taslak')) {
            $request->user()->drafts()->where('discussion_id', $discussion->id)->whereKey($request->integer('taslak'))->delete();
        }

        return redirect()->route('comments.show', $comment)->with('status', __('forum.comment_created'));
    }

    /** Permalink: redirect to the page of the discussion that holds the comment. */
    public function show(Request $request, Comment $comment): RedirectResponse
    {
        $staff = (bool) $request->user()?->canModerate();
        $discussion = $comment->discussion()->withTrashed()->firstOrFail();

        Gate::authorize('view', $discussion);
        abort_if($comment->trashed() && ! $staff, 404);

        $position = $discussion->comments()
            ->when($staff, fn ($query) => $query->withTrashed())
            ->where('id', '<=', $comment->id)
            ->count();
        $page = (int) ceil($position / Discussion::COMMENTS_PER_PAGE);

        $request->session()->reflash();

        return redirect()->to(
            route('discussions.show', [$discussion, $discussion->slug] + ($page > 1 ? ['page' => $page] : []))
            ."#yorum-{$comment->id}"
        );
    }

    public function edit(Comment $comment): View
    {
        $comment->load(['user', 'discussion' => fn ($query) => $query->withTrashed()]);

        Gate::authorize('update', $comment);

        return view('comments.edit', ['comment' => $comment]);
    }

    public function update(CommentRequest $request, Comment $comment, UpdateComment $update): RedirectResponse
    {
        $update->handle($comment, $request->user(), $request->validated());

        return redirect()->route('comments.show', $comment)->with('status', __('forum.comment_updated'));
    }

    public function destroy(Comment $comment, DeleteComment $delete): RedirectResponse
    {
        $comment->load(['discussion' => fn ($query) => $query->withTrashed()]);

        Gate::authorize('delete', $comment);

        $delete->handle($comment);

        return redirect($comment->discussion->url())->with('status', __('forum.comment_deleted'));
    }
}
