<?php

namespace App\Http\Controllers;

use App\Http\Requests\DraftRequest;
use App\Models\Draft;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DraftController extends Controller
{
    private const MAX_PER_USER = 50;

    public function index(Request $request): View
    {
        return view('drafts.index', [
            'drafts' => $request->user()->drafts()
                ->with(['category', 'discussion'])
                ->latest('updated_at')
                ->latest('id')
                ->get(),
        ]);
    }

    public function store(DraftRequest $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $draft = DB::transaction(function () use ($request, $user) {
            // Serialises this user's saves, so the limit cannot be overrun.
            DB::table('users')->where('id', $user->id)->lockForUpdate()->value('id');

            if ($user->drafts()->count() >= self::MAX_PER_USER) {
                throw ValidationException::withMessages(['body' => __('community.too_many_drafts', ['max' => self::MAX_PER_USER])]);
            }

            $draft = new Draft($request->validated());
            $draft->user()->associate($user)->save();

            return $draft;
        }, 5);

        return $this->done($request, $draft, 201);
    }

    public function update(DraftRequest $request, Draft $draft): JsonResponse|RedirectResponse
    {
        abort_unless($draft->user_id === $request->user()->id, 404);

        $draft->update($request->validated());

        return $this->done($request, $draft);
    }

    public function destroy(Request $request, Draft $draft): JsonResponse|RedirectResponse
    {
        abort_unless($draft->user_id === $request->user()->id, 404);

        $draft->delete();

        return $request->expectsJson()
            ? response()->json(['deleted' => true])
            : back()->with('status', __('community.draft_deleted'));
    }

    private function done(Request $request, Draft $draft, int $status = 200): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['id' => $draft->id], $status)
            : back()->with('status', __('community.draft_saved'));
    }
}
