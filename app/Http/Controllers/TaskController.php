<?php

namespace App\Http\Controllers;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Requests\TaskRequest;
use App\Models\Category;
use App\Models\Project;
use App\Models\Task;
use App\Services\PlatformSettingService;
use App\Services\StreakService;
use App\Services\TaskCompletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(
        private readonly PlatformSettingService $settingService,
        private readonly TaskCompletionService $completionService,
        private readonly StreakService $streakService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $tz = $this->streakService->safeTimezone($user->timezone);
        $viewMode = $request->query('view') === 'board' ? 'board' : 'list';

        $query = Task::query()
            ->where('user_id', $user->id)
            ->with(['category', 'project']);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            if (TaskStatus::tryFrom($status)) {
                $query->where('status', $status);
            }
        } elseif ($viewMode === 'list') {
            $query->where('status', '!=', TaskStatus::Archived->value);
        }

        if ($priority = $request->query('priority')) {
            if (TaskPriority::tryFrom($priority)) {
                $query->where('priority', $priority);
            }
        }

        if ($categoryId = $request->query('category_id')) {
            $query->where('category_id', (int) $categoryId);
        }

        if ($projectId = $request->query('project_id')) {
            $query->where('project_id', (int) $projectId);
        }

        if ($due = $request->query('due')) {
            $nowLocal = now()->setTimezone($tz);
            match ($due) {
                'overdue' => $query->whereNotNull('due_at')
                    ->where('due_at', '<', now()->utc())
                    ->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value]),
                'today' => $query->whereBetween('due_at', [
                    $nowLocal->copy()->startOfDay()->utc(),
                    $nowLocal->copy()->endOfDay()->utc(),
                ]),
                'week' => $query->whereBetween('due_at', [
                    $nowLocal->copy()->startOfDay()->utc(),
                    $nowLocal->copy()->addDays(7)->endOfDay()->utc(),
                ]),
                default => null,
            };
        }

        $query->orderByRaw("CASE status WHEN 'in_progress' THEN 1 WHEN 'pending' THEN 2 WHEN 'completed' THEN 3 ELSE 4 END")
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_at')
            ->latest('id');

        $tasks = $viewMode === 'board'
            ? $query->limit(60)->get()
            : $query->paginate(12)->withQueryString();

        $boardColumns = [];
        if ($viewMode === 'board') {
            $boardColumns = [
                TaskStatus::Pending->value => $tasks->where('status', TaskStatus::Pending),
                TaskStatus::InProgress->value => $tasks->where('status', TaskStatus::InProgress),
                TaskStatus::Completed->value => $tasks->where('status', TaskStatus::Completed),
                TaskStatus::Archived->value => $tasks->where('status', TaskStatus::Archived),
            ];
        }

        $categories = Category::query()->visibleTo($user)->orderBy('name')->get();
        $projects = Project::query()->where('user_id', $user->id)->orderBy('name')->get();
        $priorityXpMap = $this->settingService->priorityXpMap();

        return view('tasks.index', compact(
            'tasks',
            'boardColumns',
            'viewMode',
            'categories',
            'projects',
            'priorityXpMap',
        ));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $categories = Category::query()->visibleTo($user)->orderBy('name')->get();
        $projects = Project::query()->where('user_id', $user->id)->orderBy('name')->get();
        $priorityXpMap = $this->settingService->priorityXpMap();

        return view('tasks.create', compact('categories', 'projects', 'priorityXpMap'));
    }

    public function store(TaskRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $tz = $this->streakService->safeTimezone($user->timezone);

        $priority = TaskPriority::from($data['priority']);
        $dueAt = ! empty($data['due_at'])
            ? Carbon::parse($data['due_at'], $tz)->utc()
            : null;

        $task = new Task([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'project_id' => $data['project_id'] ?? null,
            'priority' => $priority,
            'status' => TaskStatus::from($data['status'] ?? TaskStatus::Pending->value),
            'due_at' => $dueAt,
            'estimated_minutes' => $data['estimated_minutes'] ?? null,
        ]);

        // Server-enforced ownership and priority-derived XP reward.
        $task->user_id = $user->id;
        $task->xp_reward = $this->settingService->taskXpForPriority($priority);
        $task->save();

        if ($request->boolean('from_dashboard')) {
            return redirect()->route('dashboard')->with('status', "Task \"{$task->title}\" created (+{$task->xp_reward} XP upon completion).");
        }

        return redirect()->route('tasks.show', $task)->with('status', "Task \"{$task->title}\" created.");
    }

    public function show(Request $request, Task $task): View
    {
        $this->authorize('view', $task);
        $task->load(['category', 'project']);

        $xpEntry = $request->user()
            ->xpTransactions()
            ->where('source_type', 'task')
            ->where('source_id', $task->id)
            ->first();

        return view('tasks.show', compact('task', 'xpEntry'));
    }

    public function edit(Request $request, Task $task): View
    {
        $this->authorize('update', $task);
        $user = $request->user();
        $categories = Category::query()->visibleTo($user)->orderBy('name')->get();
        $projects = Project::query()->where('user_id', $user->id)->orderBy('name')->get();
        $priorityXpMap = $this->settingService->priorityXpMap();

        return view('tasks.edit', compact('task', 'categories', 'projects', 'priorityXpMap'));
    }

    public function update(TaskRequest $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        $data = $request->validated();
        $tz = $this->streakService->safeTimezone($request->user()->timezone);
        $priority = TaskPriority::from($data['priority']);

        $task->fill([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'project_id' => $data['project_id'] ?? null,
            'priority' => $priority,
            'due_at' => ! empty($data['due_at']) ? Carbon::parse($data['due_at'], $tz)->utc() : null,
            'estimated_minutes' => $data['estimated_minutes'] ?? null,
        ]);

        // Only recalculate XP reward if the task has not already been awarded XP.
        if (! $task->isCompleted()) {
            $task->xp_reward = $this->settingService->taskXpForPriority($priority);
            if (! empty($data['status'])) {
                $task->status = TaskStatus::from($data['status']);
            }
        }

        $task->save();

        return redirect()->route('tasks.show', $task)->with('status', 'Task updated successfully.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        $this->authorize('delete', $task);
        $title = $task->title;
        $task->delete();

        return redirect()->route('tasks.index')->with('status', "Task \"{$title}\" deleted. Historical XP records remain intact.");
    }

    public function complete(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        $summary = $this->completionService->complete($request->user(), $task);

        if ($summary['already_completed']) {
            return back()->with('status', 'This task was already completed. No duplicate XP awarded.');
        }

        $parts = [];
        if ($summary['xp_awarded'] > 0) {
            $parts[] = "Task completed! Earned +{$summary['xp_awarded']} XP.";
        } else {
            $parts[] = 'Task marked completed again (XP was already awarded on first completion).';
        }

        if ($summary['leveled_up']) {
            $parts[] = "Level Up! You reached Level {$summary['level_after']}!";
        }

        if (! empty($summary['completed_quests'])) {
            $questNames = implode(', ', array_map(fn ($q) => $q['quest']->title, $summary['completed_quests']));
            $parts[] = "Quest completed: {$questNames}.";
        }

        if (! empty($summary['unlocked_achievements'])) {
            $achNames = implode(', ', array_map(fn ($a) => $a->name, $summary['unlocked_achievements']));
            $parts[] = "Achievement unlocked: {$achNames}!";
        }

        return back()->with('status', implode(' ', $parts));
    }

    public function reopen(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);
        $this->completionService->reopen($request->user(), $task);

        return back()->with('status', 'Task reopened. Note: completing it again will not award duplicate XP.');
    }

    public function archive(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);
        $this->completionService->archive($request->user(), $task);

        return back()->with('status', 'Task archived.');
    }

    public function start(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        if ($task->status === TaskStatus::Pending) {
            $task->status = TaskStatus::InProgress;
            $task->save();
        }

        return back()->with('status', 'Task moved to In Progress.');
    }
}
