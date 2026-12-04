<?php

namespace App\Http\Controllers;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Requests\SubmitTaskProofRequest;
use App\Http\Requests\TaskRequest;
use App\Models\Category;
use App\Models\Project;
use App\Models\Task;
use App\Services\StreakService;
use App\Services\TaskCompletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(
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
            ->with(['category', 'project'])
            ->withCount('proofs');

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
                    ->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value, TaskStatus::Rejected->value]),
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

        $query->orderByRaw("CASE status WHEN 'rejected' THEN 1 WHEN 'in_progress' THEN 2 WHEN 'pending' THEN 3 WHEN 'pending_review' THEN 4 WHEN 'completed' THEN 5 ELSE 6 END")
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
                TaskStatus::PendingReview->value => $tasks->where('status', TaskStatus::PendingReview),
                TaskStatus::Rejected->value => $tasks->where('status', TaskStatus::Rejected),
                TaskStatus::Completed->value => $tasks->where('status', TaskStatus::Completed),
                TaskStatus::Archived->value => $tasks->where('status', TaskStatus::Archived),
            ];
        }

        $categories = Category::query()->visibleTo($user)->orderBy('name')->get();
        $projects = Project::query()->where('user_id', $user->id)->orderBy('name')->get();

        return view('tasks.index', compact(
            'tasks',
            'boardColumns',
            'viewMode',
            'categories',
            'projects',
        ));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $categories = Category::query()->visibleTo($user)->orderBy('name')->get();
        $projects = Project::query()->where('user_id', $user->id)->orderBy('name')->get();

        return view('tasks.create', compact('categories', 'projects'));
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

        // Server-enforced ownership; XP reward is strictly assigned by an administrator during review.
        $task->user_id = $user->id;
        $task->xp_reward = null;
        $task->save();

        if ($request->boolean('from_dashboard')) {
            return redirect()->route('dashboard')->with('status', "Task \"{$task->title}\" created. Upload proof when done so an admin can verify completion and award XP.");
        }

        return redirect()->route('tasks.show', $task)->with('status', "Task \"{$task->title}\" created. Submit proof when finished for admin review.");
    }

    public function show(Request $request, Task $task): View
    {
        $this->authorize('view', $task);
        $task->load(['category', 'project', 'proofs', 'reviewer']);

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

        return view('tasks.edit', compact('task', 'categories', 'projects'));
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

        // Users cannot change status of tasks awaiting review or already approved by an admin.
        if (! $task->isCompleted() && ! $task->isPendingReview() && ! empty($data['status'])) {
            $task->status = TaskStatus::from($data['status']);
        }

        $task->save();

        return redirect()->route('tasks.show', $task)->with('status', 'Task updated successfully.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        $this->authorize('delete', $task);
        $title = $task->title;

        foreach ($task->proofs as $proof) {
            Storage::disk('local')->delete($proof->file_path);
        }

        $task->delete();

        return redirect()->route('tasks.index')->with('status', "Task \"{$title}\" deleted. Historical XP records remain intact.");
    }

    public function submitForReview(SubmitTaskProofRequest $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        $uploadedFiles = $request->file('proofs', []);
        if (! is_array($uploadedFiles)) {
            $uploadedFiles = $uploadedFiles ? [$uploadedFiles] : [];
        }

        $this->completionService->submitForReview(
            user: $request->user(),
            task: $task,
            uploadedFiles: $uploadedFiles,
            submissionNote: $request->validated('submission_note'),
        );

        return redirect()
            ->route('tasks.show', $task)
            ->with('status', 'Proof submitted! Your task is now Pending Review — an administrator will verify completion and assign your XP.');
    }

    public function withdrawReview(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);
        $this->completionService->withdrawSubmission($request->user(), $task);

        return redirect()
            ->route('tasks.show', $task)
            ->with('status', 'Submission withdrawn. You can update your proof files and resubmit when ready.');
    }

    public function reopen(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);
        $this->completionService->reopen($request->user(), $task);

        return back()->with('status', 'Task moved back to Pending.');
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

        if (in_array($task->status, [TaskStatus::Pending, TaskStatus::Rejected], true)) {
            $task->status = TaskStatus::InProgress;
            $task->save();
        }

        return back()->with('status', 'Task moved to In Progress.');
    }
}
