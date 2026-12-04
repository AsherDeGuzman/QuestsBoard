<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveTaskReviewRequest;
use App\Http\Requests\Admin\RejectTaskReviewRequest;
use App\Models\Task;
use App\Services\PlatformSettingService;
use App\Services\TaskCompletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminTaskReviewController extends Controller
{
    public function __construct(
        private readonly TaskCompletionService $completionService,
        private readonly PlatformSettingService $settingService,
    ) {}

    public function index(Request $request): View
    {
        $statusFilter = (string) $request->query('status', TaskStatus::PendingReview->value);
        $allowedFilters = [
            TaskStatus::PendingReview->value,
            TaskStatus::Completed->value,
            TaskStatus::Rejected->value,
            'all',
        ];
        if (! in_array($statusFilter, $allowedFilters, true)) {
            $statusFilter = TaskStatus::PendingReview->value;
        }

        $query = Task::query()
            ->with(['user', 'category', 'project', 'reviewer'])
            ->withCount('proofs');

        if ($statusFilter === 'all') {
            $query->whereIn('status', [
                TaskStatus::PendingReview->value,
                TaskStatus::Completed->value,
                TaskStatus::Rejected->value,
            ]);
        } else {
            $query->where('status', $statusFilter);
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($priority = $request->query('priority')) {
            if (TaskPriority::tryFrom($priority)) {
                $query->where('priority', $priority);
            }
        }

        if ($statusFilter === TaskStatus::PendingReview->value) {
            $query->orderBy('submitted_at')->orderBy('id');
        } else {
            $query->latest('reviewed_at')->latest('submitted_at')->latest('id');
        }

        $tasks = $query->paginate(15)->withQueryString();

        $rawCounts = Task::query()
            ->whereIn('status', [
                TaskStatus::PendingReview->value,
                TaskStatus::Completed->value,
                TaskStatus::Rejected->value,
            ])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [
            'pending_review' => (int) ($rawCounts[TaskStatus::PendingReview->value] ?? 0),
            'completed' => (int) ($rawCounts[TaskStatus::Completed->value] ?? 0),
            'rejected' => (int) ($rawCounts[TaskStatus::Rejected->value] ?? 0),
        ];

        return view('admin.task-reviews.index', compact('tasks', 'statusFilter', 'counts'));
    }

    public function show(Task $task): View
    {
        $task->load(['user', 'category', 'project', 'proofs', 'reviewer']);

        $suggestedXp = $this->settingService->taskXpForPriority($task->priority);
        $maxTaskXp = max(1, $this->settingService->getInt('max_task_xp', 200));
        $priorityXpMap = $this->settingService->priorityXpMap();

        $xpEntry = $task->user
            ->xpTransactions()
            ->where('source_type', 'task')
            ->where('source_id', $task->id)
            ->first();

        return view('admin.task-reviews.show', compact(
            'task',
            'suggestedXp',
            'maxTaskXp',
            'priorityXpMap',
            'xpEntry',
        ));
    }

    public function approve(ApproveTaskReviewRequest $request, Task $task): RedirectResponse
    {
        $summary = $this->completionService->approve(
            admin: $request->user(),
            task: $task,
            xpReward: (int) $request->validated('xp_reward'),
            reviewNotes: $request->validated('review_notes'),
            ipAddress: $request->ip(),
        );

        if ($summary['already_completed']) {
            return redirect()
                ->route('admin.task-reviews.show', $task)
                ->with('status', 'This task was already approved and completed. No duplicate XP was awarded.');
        }

        $ownerName = $task->user->name;

        return redirect()
            ->route('admin.task-reviews.index')
            ->with('status', "Approved \"{$task->title}\" for {$ownerName} and awarded +{$summary['xp_awarded']} XP.");
    }

    public function reject(RejectTaskReviewRequest $request, Task $task): RedirectResponse
    {
        $this->completionService->reject(
            admin: $request->user(),
            task: $task,
            reviewNotes: (string) $request->validated('review_notes'),
            ipAddress: $request->ip(),
        );

        $ownerName = $task->user->name;

        return redirect()
            ->route('admin.task-reviews.index')
            ->with('status', "Marked \"{$task->title}\" as Needs Revision. {$ownerName} has been notified with your feedback.");
    }
}
