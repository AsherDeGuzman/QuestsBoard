<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $personalCategories = Category::query()
            ->where('user_id', $user->id)
            ->withCount(['tasks' => fn ($q) => $q->where('user_id', $user->id)])
            ->orderBy('name')
            ->get();

        $globalCategories = Category::query()
            ->whereNull('user_id')
            ->withCount(['tasks' => fn ($q) => $q->where('user_id', $user->id)])
            ->orderBy('name')
            ->get();

        return view('categories.index', compact('personalCategories', 'globalCategories'));
    }

    public function create(): View
    {
        return view('categories.create');
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = new Category($request->validated());
        $category->user_id = $request->user()->id;
        $category->save();

        return redirect()->route('categories.index')->with('status', "Category \"{$category->name}\" created.");
    }

    public function edit(Category $category): View
    {
        $this->authorize('update', $category);

        return view('categories.edit', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $this->authorize('update', $category);
        $category->update($request->validated());

        return redirect()->route('categories.index')->with('status', "Category \"{$category->name}\" updated.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);
        $linkedCount = $category->tasks()->count();
        $name = $category->name;

        // Foreign key is nullOnDelete: tasks are preserved and simply become uncategorized.
        $category->delete();

        $extra = $linkedCount > 0
            ? " {$linkedCount} linked task(s) were preserved and set to Uncategorized."
            : '';

        return redirect()->route('categories.index')->with('status', "Category \"{$name}\" deleted.{$extra}");
    }
}
