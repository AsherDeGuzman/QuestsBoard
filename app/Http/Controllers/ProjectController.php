<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Http\Requests\ProjectRequest;
use App\Models\Project;
use App\Services\AchievementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(
        private readonly AchievementService $achievementService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $statusFilter = $request->query('status');

        $projects = Project::query()
            ->where('user_id', $user->id)
            ->when($statusFilter && ProjectStatus::tryFrom($statusFilter), fn ($q) => $q->where('status', $statusFilter))
            ->withCount([
                'tasks',
                'tasks as completed_tasks_count' => fn ($q) => $q->where('status', TaskStatus::Completed->value),
            ])
            ->latest('updated_at')
            ->paginate(9)
            ->withQueryString();

        return view('projects.index', compact('projects', 'statusFilter'));
    }

    public function create(): View
    {
        return view('projects.create');
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        $project = new Project($request->validated());
        $project->user_id = $request->user()->id;
        $project->save();

        if ($project->status === ProjectStatus::Completed) {
            $this->achievementService->evaluate($request->user());
        }

        return redirect()->route('projects.show', $project)->with('status', "Project \"{$project->name}\" created.");
    }

    public function show(Project $project): View
    {
        $this->authorize('view', $project);

        $project->loadCount([
            'tasks',
            'tasks as completed_tasks_count' => fn ($q) => $q->where('status', TaskStatus::Completed->value),
        ]);

        $tasks = $project->tasks()
            ->with('category')
            ->withCount('proofs')
            ->orderByRaw("CASE status WHEN 'rejected' THEN 1 WHEN 'in_progress' THEN 2 WHEN 'pending' THEN 3 WHEN 'pending_review' THEN 4 WHEN 'completed' THEN 5 ELSE 6 END")
            ->orderBy('due_at')
            ->paginate(10);

        return view('projects.show', compact('project', 'tasks'));
    }

    public function edit(Project $project): View
    {
        $this->authorize('update', $project);

        return view('projects.edit', compact('project'));
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);
        $wasCompleted = $project->status === ProjectStatus::Completed;

        $project->update($request->validated());

        $unlockedText = '';
        if (! $wasCompleted && $project->status === ProjectStatus::Completed) {
            $unlocked = $this->achievementService->evaluate($request->user());
            if ($unlocked !== []) {
                $unlockedText = ' Achievement unlocked: '.implode(', ', array_map(fn ($a) => $a->name, $unlocked)).'!';
            }
        }

        return redirect()->route('projects.show', $project)->with('status', "Project updated.{$unlockedText}");
    }

    public function destroy(Project $project): RedirectResponse
    {
        $this->authorize('delete', $project);
        $linkedCount = $project->tasks()->count();
        $name = $project->name;

        // Foreign key is nullOnDelete: tasks are never silently deleted.
        $project->delete();

        $extra = $linkedCount > 0
            ? " {$linkedCount} linked task(s) were preserved without a project."
            : '';

        return redirect()->route('projects.index')->with('status', "Project \"{$name}\" deleted.{$extra}");
    }
}
