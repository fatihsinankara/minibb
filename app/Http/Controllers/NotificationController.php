<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Discussion;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()->notifications()->paginate(30);
        $items = $notifications->getCollection();

        // Titles and survivors in two queries; deleted targets simply do not come back.
        $titles = Discussion::whereKey($items->pluck('data.discussion_id')->unique()->all())->pluck('title', 'id');
        $comments = Comment::whereKey($items->pluck('data.comment_id')->filter()->all())->pluck('id')->flip();

        $items->each(function (DatabaseNotification $notification) use ($titles, $comments) {
            $data = $notification->data;
            $title = $titles->get($data['discussion_id']);
            $gone = $title === null || ($data['comment_id'] && ! $comments->has($data['comment_id']));

            $notification->setAttribute('text', __("community.notification.{$notification->type}", ['actor' => $data['actor']]));
            $notification->setAttribute('title', $gone ? null : $title);
        });

        return view('notifications.index', ['notifications' => $notifications]);
    }

    public function show(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $data = $notification->data;
        $discussion = Discussion::find($data['discussion_id']);
        $comment = $data['comment_id'] ? Comment::find($data['comment_id']) : null;

        if (! $discussion || ($data['comment_id'] && ! $comment)) {
            return redirect()->route('notifications.index')->with('status', __('community.target_gone'));
        }

        return $comment ? redirect()->route('comments.show', $comment) : redirect($discussion->url());
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', __('community.all_read'));
    }
}
