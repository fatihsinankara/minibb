<?php

namespace App\Http\Controllers;

use App\Http\Requests\PreviewRequest;
use App\Support\Markdown;
use Illuminate\Http\JsonResponse;

class PreviewController extends Controller
{
    public function __invoke(PreviewRequest $request): JsonResponse
    {
        return response()->json(['html' => Markdown::toHtml($request->string('body')->toString())]);
    }
}
