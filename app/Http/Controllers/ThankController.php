<?php

namespace App\Http\Controllers;

use App\Actions\Forum\ThankContent;
use App\Actions\Forum\UnthankContent;
use App\Models\Comment;
use App\Models\Discussion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ThankController extends Controller
{
    public function storeDiscussion(Request $request, Discussion $discussion, ThankContent $action): JsonResponse|RedirectResponse
    {
        return $this->apply($request, $discussion, $action, true);
    }

    public function destroyDiscussion(Request $request, Discussion $discussion, UnthankContent $action): JsonResponse|RedirectResponse
    {
        return $this->apply($request, $discussion, $action, false);
    }

    public function storeComment(Request $request, Comment $comment, ThankContent $action): JsonResponse|RedirectResponse
    {
        return $this->apply($request, $comment, $action, true);
    }

    public function destroyComment(Request $request, Comment $comment, UnthankContent $action): JsonResponse|RedirectResponse
    {
        return $this->apply($request, $comment, $action, false);
    }

    private function apply(Request $request, Discussion|Comment $content, ThankContent|UnthankContent $action, bool $thanked): JsonResponse|RedirectResponse
    {
        Gate::authorize('thank', $content);

        $count = $action->handle($request->user(), $content);

        if ($request->expectsJson()) {
            return response()->json(['thanked' => $thanked, 'count' => $count]);
        }

        return $content instanceof Comment
            ? redirect()->route('comments.show', $content)
            : redirect($content->url());
    }
}
