<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Discussion;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function show(Request $request, User $user): View
    {
        return view('users.show', [
            'user' => $user,
            'discussions' => $this->discussionsOf($request, $user)->limit(5)->get(),
            'comments' => $this->commentsOf($user)->limit(5)->get(),
        ]);
    }

    public function discussions(Request $request, User $user): View
    {
        return view('users.discussions', [
            'user' => $user,
            'discussions' => $this->discussionsOf($request, $user)->paginate(30),
        ]);
    }

    public function comments(User $user): View
    {
        return view('users.comments', [
            'user' => $user,
            'comments' => $this->commentsOf($user)->paginate(20),
        ]);
    }

    /** @return Builder<Discussion> */
    private function discussionsOf(Request $request, User $user): Builder
    {
        return Discussion::forListing($request->user())
            ->where('discussions.user_id', $user->id)
            ->latest('discussions.id');
    }

    /** @return Builder<Comment> */
    private function commentsOf(User $user): Builder
    {
        return Comment::where('user_id', $user->id)
            ->whereHas('discussion')
            ->with(['discussion' => fn ($query) => $query->select(Discussion::LIST_COLUMNS)->with('category')])
            ->latest('id');
    }
}
