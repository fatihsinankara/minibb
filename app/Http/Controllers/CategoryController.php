<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Discussion;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(): View
    {
        $latest = fn ($query) => $query
            ->select(array_map(fn (string $column) => "discussions.{$column}", Discussion::LIST_COLUMNS))
            ->with(['user', 'lastCommenter']);

        return view('categories.index', [
            'categories' => Category::whereNull('parent_id')
                ->orderBy('position')
                ->with(['latestDiscussion' => $latest, 'children.latestDiscussion' => $latest])
                ->get(),
        ]);
    }

    public function show(Request $request, Category $category): View
    {
        $category->load(['parent', 'children']);

        return view('categories.show', [
            'category' => $category,
            'discussions' => Discussion::forListing($request->user())
                ->whereIn('discussions.category_id', [$category->id, ...$category->children->modelKeys()])
                ->pinnedFirst()
                ->paginate(30),
        ]);
    }
}
