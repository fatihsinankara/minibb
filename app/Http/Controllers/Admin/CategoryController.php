<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::whereNull('parent_id')->with('children')->orderBy('position')->orderBy('name')->get();

        return view('admin.categories.index', ['categories' => $categories]);
    }

    public function create(): View
    {
        return $this->form('admin.categories.create', new Category(['position' => 0, 'is_staff_only' => false]));
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        Category::create($request->validated());

        return redirect()->route('admin.categories.index')->with('status', __('admin.category_created'));
    }

    public function edit(Category $category): View
    {
        return $this->form('admin.categories.edit', $category);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()->route('admin.categories.index')->with('status', __('admin.category_updated'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        $reason = match (true) {
            $category->children()->exists() => 'admin.category_has_children',
            $category->discussions()->withTrashed()->exists() => 'admin.category_has_discussions',
            default => null,
        };

        if ($reason !== null) {
            return back()->withErrors(['category' => __($reason)]);
        }

        $category->delete();

        return redirect()->route('admin.categories.index')->with('status', __('admin.category_deleted'));
    }

    private function form(string $view, Category $category): View
    {
        // A category that has children cannot become a child itself.
        $parents = $category->exists && $category->children()->exists()
            ? new Collection
            : Category::whereNull('parent_id')
                ->when($category->exists, fn ($query) => $query->whereKeyNot($category->id))
                ->orderBy('position')
                ->get();

        return view($view, ['category' => $category, 'parents' => $parents]);
    }
}
