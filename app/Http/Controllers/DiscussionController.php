<?php

namespace App\Http\Controllers;

use App\Actions\Forum\CreateDiscussion;
use App\Actions\Forum\DeleteDiscussion;
use App\Actions\Forum\UpdateDiscussion;
use App\Http\Requests\StoreDiscussionRequest;
use App\Http\Requests\UpdateDiscussionRequest;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Discussion;
use App\Models\DiscussionRead;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DiscussionController extends Controller
{
    public function index(Request $request): View
    {
        return view('discussions.index', [
            'discussions' => Discussion::forListing($request->user())->pinnedFirst()->paginate(30),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Discussion::class);

        $user = $request->user();
        $draftId = $request->integer('taslak');
        $draft = $draftId ? $user->drafts()->whereNull('discussion_id')->find($draftId) : null;
        $slug = $request->string('kategori')->toString();
        $selected = $slug !== '' ? Category::where('slug', $slug)->first() : null;

        return view('discussions.create', [
            'categories' => Category::tree($user),
            'selected' => $selected && Gate::allows('create', [Discussion::class, $selected])
                ? $selected->id
                : $draft?->category_id,
            'draft' => $draft,
        ]);
    }

    public function store(StoreDiscussionRequest $request, CreateDiscussion $create): RedirectResponse
    {
        $data = $request->validated();
        $discussion = $create->handle($request->user(), Category::findOrFail($data['category_id']), $data);

        if ($request->integer('taslak')) {
            $request->user()->drafts()->whereNull('discussion_id')->whereKey($request->integer('taslak'))->delete();
        }

        return redirect($discussion->url())->with('status', __('forum.discussion_created'));
    }

    public function show(Request $request, Discussion $discussion, ?string $slug = null): View|RedirectResponse
    {
        Gate::authorize('view', $discussion);

        if ($slug !== $discussion->slug) {
            // The query string is appended, not passed to route(), where its keys could replace route parameters.
            // Temporary: a title changed and changed back must not loop in browser caches.
            $query = $request->getQueryString();

            return redirect()->to($discussion->url().($query === null ? '' : "?{$query}"), 302);
        }

        $user = $request->user();
        $mine = fn ($query) => $query->where('user_id', $user?->id);

        if (! $discussion->trashed()) {
            $this->countView($request, $discussion);
        }

        $discussion->load(['user', 'category.parent'])
            ->loadExists(['bookmarks as is_bookmarked' => $mine, 'thanks as is_thanked' => $mine]);

        /** @var LengthAwarePaginator<int, Comment> $comments */
        $comments = $discussion->comments()
            ->when($user?->canModerate(), fn ($query) => $query->withTrashed())
            ->with('user')
            ->withExists(['thanks as is_thanked' => $mine])
            ->orderBy('id')
            ->paginate(Discussion::COMMENTS_PER_PAGE);

        // So that policy checks in the view do not query once per comment.
        $comments->getCollection()->each->setRelation('discussion', $discussion);

        if ($user && ! $discussion->trashed()) {
            $this->markRead($user, $discussion, $comments->getCollection()->last()?->id);
        }

        $draftId = $request->integer('taslak');

        return view('discussions.show', [
            'discussion' => $discussion,
            'comments' => $comments,
            'draft' => $user && $draftId ? $user->drafts()->where('discussion_id', $discussion->id)->find($draftId) : null,
        ]);
    }

    public function edit(Discussion $discussion): View
    {
        Gate::authorize('update', $discussion);

        return view('discussions.edit', ['discussion' => $discussion->load(['user', 'category.parent'])]);
    }

    public function update(UpdateDiscussionRequest $request, Discussion $discussion, UpdateDiscussion $update): RedirectResponse
    {
        $discussion = $update->handle($discussion, $request->user(), $request->validated());

        return redirect($discussion->url())->with('status', __('forum.discussion_updated'));
    }

    public function destroy(Discussion $discussion, DeleteDiscussion $delete): RedirectResponse
    {
        Gate::authorize('delete', $discussion);

        $delete->handle($discussion);

        return redirect()->route('categories.show', $discussion->category)->with('status', __('forum.discussion_deleted'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $user = $request->user();
        $user->forceFill(['all_read_at' => now()])->save();

        // Without this, the next comment on a discussion read earlier would count everything before it too.
        DB::update('update discussion_reads set read_comments_count =
            (select comments_count from discussions where discussions.id = discussion_reads.discussion_id)
            where user_id = ?', [$user->id]);

        return back()->with('status', __('forum.all_read'));
    }

    /** Once per session, without touching updated_at. */
    private function countView(Request $request, Discussion $discussion): void
    {
        $seen = $request->session()->get('viewed_discussions', []);

        if (in_array($discussion->id, $seen, true)) {
            return;
        }

        $request->session()->put('viewed_discussions', [...$seen, $discussion->id]);
        DB::table('discussions')->where('id', $discussion->id)->increment('views_count');
        $discussion->views_count++;
        $discussion->syncOriginalAttribute('views_count');
    }

    /** Remember how many comments the user has reached; never goes backwards on earlier pages. */
    private function markRead(User $user, Discussion $discussion, ?int $lastId): void
    {
        $reached = $lastId ? $discussion->comments()->where('id', '<=', $lastId)->count() : 0;
        $previous = (int) $user->discussionReads()->where('discussion_id', $discussion->id)->value('read_comments_count');

        DiscussionRead::upsert(
            [[
                'user_id' => $user->id,
                'discussion_id' => $discussion->id,
                'read_comments_count' => min(max($reached, $previous), $discussion->comments_count),
                'last_read_at' => now(),
            ]],
            ['user_id', 'discussion_id'],
            ['read_comments_count', 'last_read_at'],
        );
    }
}
