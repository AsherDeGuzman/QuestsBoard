<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminCategoryRequest;
use App\Models\Category;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminCategoryController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(): View
    {
        $globalCategories = Category::query()
            ->whereNull('user_id')
            ->withCount('tasks')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.categories.index', compact('globalCategories'));
    }

    public function create(): View
    {
        return view('admin.categories.create');
    }

    public function store(AdminCategoryRequest $request): RedirectResponse
    {
        $category = new Category($request->validated());
        $category->user_id = null;
        $category->save();

        $this->auditLogService->log(
            actor: $request->user(),
            action: 'category.global_created',
            subjectType: Category::class,
            subjectId: $category->id,
            metadata: ['name' => $category->name],
            ipAddress: $request->ip(),
        );

        return redirect()->route('admin.categories.index')->with('status', "Global category \"{$category->name}\" created.");
    }

    public function edit(Category $category): View
    {
        abort_unless($category->isGlobal(), 404);

        return view('admin.categories.edit', compact('category'));
    }

    public function update(AdminCategoryRequest $request, Category $category): RedirectResponse
    {
        abort_unless($category->isGlobal(), 404);
        $category->update($request->validated());

        $this->auditLogService->log(
            actor: $request->user(),
            action: 'category.global_updated',
            subjectType: Category::class,
            subjectId: $category->id,
            metadata: ['name' => $category->name],
            ipAddress: $request->ip(),
        );

        return redirect()->route('admin.categories.index')->with('status', "Global category \"{$category->name}\" updated.");
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        abort_unless($category->isGlobal(), 404);
        $name = $category->name;
        $linkedCount = $category->tasks()->count();
        $id = $category->id;

        $category->delete();

        $this->auditLogService->log(
            actor: $request->user(),
            action: 'category.global_deleted',
            subjectType: Category::class,
            subjectId: $id,
            metadata: ['name' => $name, 'unlinked_tasks' => $linkedCount],
            ipAddress: $request->ip(),
        );

        return redirect()->route('admin.categories.index')
            ->with('status', "Global category \"{$name}\" removed ({$linkedCount} tasks preserved as uncategorized).");
    }
}
