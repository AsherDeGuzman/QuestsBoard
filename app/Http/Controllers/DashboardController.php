<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Category;
use App\Models\Project;
use App\Models\Task;
use App\Models\UserAchievement;
use App\Models\XpTransaction;
use App\Services\LevelService;
use App\Services\QuestProgressService;
use App\Services\StreakService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly LevelService $levelService,
        private readonly StreakService $streakService,
        private readonly QuestProgressService $questProgressService,
    ) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $tz = $this->streakService->safeTimezone($user->timezone);
        $nowLocal = now()->setTimezone($tz);
        $todayEndUtc = $nowLocal->copy()->endOfDay()->utc();

        $levelProgress = $this->levelService->progressForXp((int) $user->total_xp);
        $streak = $this->streakService->summaryForUser($user);
        $activeQuests = $this->questProgressService->syncActiveQuestsForUser($user);

        // Today's & urgent focus tasks (eager-loaded to prevent N+1).
        $focusTasks = Task::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value, TaskStatus::Rejected->value])
            ->with(['category', 'project'])
            ->orderByRaw("CASE status WHEN 'rejected' THEN 0 ELSE 1 END")
            ->orderByRaw('CASE WHEN due_at IS NOT NULL AND due_at <= ? THEN 0 ELSE 1 END', [$todayEndUtc->format('Y-m-d H:i:s')])
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")
            ->orderBy('due_at')
            ->limit(6)
            ->get();

        // Task statistics via single aggregate query.
        $statusCounts = Task::query()
            ->where('user_id', $user->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $overdueCount = Task::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value, TaskStatus::Rejected->value])
            ->whereNotNull('due_at')
            ->where('due_at', '<', now()->utc())
            ->count();

        $taskStats = [
            'pending' => (int) ($statusCounts[TaskStatus::Pending->value] ?? 0),
            'in_progress' => (int) ($statusCounts[TaskStatus::InProgress->value] ?? 0),
            'pending_review' => (int) ($statusCounts[TaskStatus::PendingReview->value] ?? 0),
            'rejected' => (int) ($statusCounts[TaskStatus::Rejected->value] ?? 0),
            'completed' => (int) ($statusCounts[TaskStatus::Completed->value] ?? 0),
            'overdue' => $overdueCount,
        ];

        $recentAchievements = UserAchievement::query()
            ->where('user_id', $user->id)
            ->with('achievementDefinition')
            ->latest('unlocked_at')
            ->limit(4)
            ->get();

        $recentXp = XpTransaction::query()
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->limit(6)
            ->get();

        // 7-day XP chart in user's local timezone.
        $sevenDaysAgoUtc = $nowLocal->copy()->subDays(6)->startOfDay()->utc();
        $xpRows = XpTransaction::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', $sevenDaysAgoUtc)
            ->get(['amount', 'created_at']);

        $dailyBuckets = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = $nowLocal->copy()->subDays($i);
            $dailyBuckets[$d->toDateString()] = ['label' => $d->format('M j'), 'xp' => 0];
        }
        foreach ($xpRows as $row) {
            $localKey = $row->created_at->copy()->setTimezone($tz)->toDateString();
            if (isset($dailyBuckets[$localKey])) {
                $dailyBuckets[$localKey]['xp'] += (int) $row->amount;
            }
        }

        $xpChart = [
            'labels' => array_column($dailyBuckets, 'label'),
            'values' => array_column($dailyBuckets, 'xp'),
        ];

        $categories = Category::query()->visibleTo($user)->orderBy('name')->get();
        $projects = Project::query()
            ->where('user_id', $user->id)
            ->where('status', ProjectStatus::Active->value)
            ->orderBy('name')
            ->get();

        return view('dashboard.index', compact(
            'user',
            'levelProgress',
            'streak',
            'activeQuests',
            'focusTasks',
            'taskStats',
            'recentAchievements',
            'recentXp',
            'xpChart',
            'categories',
            'projects',
        ));
    }
}
