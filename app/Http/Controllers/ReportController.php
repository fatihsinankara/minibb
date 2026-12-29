<?php

namespace App\Http\Controllers;

use App\Actions\Forum\ReportContent;
use App\Http\Requests\ReportRequest;
use App\Models\Comment;
use App\Models\Discussion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class ReportController extends Controller
{
    public function discussion(ReportRequest $request, Discussion $discussion, ReportContent $report): JsonResponse|RedirectResponse
    {
        $report->handle($request->user(), $discussion, $request->validated('reason'));

        return $this->done($request, $discussion->url());
    }

    public function comment(ReportRequest $request, Comment $comment, ReportContent $report): JsonResponse|RedirectResponse
    {
        $report->handle($request->user(), $comment, $request->validated('reason'));

        return $this->done($request, route('comments.show', $comment));
    }

    private function done(ReportRequest $request, string $url): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['reported' => true])
            : redirect($url)->with('status', __('community.reported'));
    }
}
