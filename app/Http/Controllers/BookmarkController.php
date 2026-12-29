<?php

namespace App\Http\Controllers;

use App\Models\Discussion;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookmarkController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('bookmarks.index', [
            'discussions' => Discussion::forListing($user)
                ->join('bookmarks', fn ($join) => $join
                    ->on('bookmarks.discussion_id', '=', 'discussions.id')
                    ->where('bookmarks.user_id', $user->id))
                ->orderByDesc('bookmarks.id')
                ->paginate(30),
        ]);
    }

    public function store(Request $request, Discussion $discussion): JsonResponse|RedirectResponse
    {
        DB::table('bookmarks')->insertOrIgnore([
            'user_id' => $request->user()->id,
            'discussion_id' => $discussion->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->done($request, $discussion, true);
    }

    public function destroy(Request $request, Discussion $discussion): JsonResponse|RedirectResponse
    {
        $discussion->bookmarks()->where('user_id', $request->user()->id)->delete();

        return $this->done($request, $discussion, false);
    }

    private function done(Request $request, Discussion $discussion, bool $bookmarked): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['bookmarked' => $bookmarked])
            : redirect($discussion->url());
    }
}
