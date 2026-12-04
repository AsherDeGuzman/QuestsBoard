<?php

namespace App\Http\Controllers\Admin;

use App\Enums\QuestStatus;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Models\AchievementDefinition;
use App\Models\AuditLog;
use App\Models\QuestDefinition;
use App\Models\Task;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\XpTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $days = in_array((int) $request->query('days', 14), [7, 14, 30], true)
            ? (int) $request->query('days', 14)
            : 14;

        $since = now()->utc()->subDays($days - 1)->startOfDay();

        $metrics = [
            'total_users' => User::query()->count(),
            'active_accounts' => User::query()->where('is_active', true)->count(),
            'active_users_period' => XpTransaction::query()
                ->where('created_at', '>=', $since)
                ->distinct('user_id')
                ->count('user_id'),
            'tasks_completed_total' => Task::query()->where('status', TaskStatus::Completed->value)->count(),
            'tasks_pending_review' => Task::query()->where('status', TaskStatus::PendingReview->value)->count(),
            'tasks_completed_period' => Task::query()
                ->where('status', TaskStatus::Completed->value)
                ->where('completed_at', '>=', $since)
                ->count(),
            'xp_awarded_total' => (int) XpTransaction::query()->where('amount', '>', 0)->sum('amount'),
            'xp_awarded_period' => (int) XpTransaction::query()
                ->where('amount', '>', 0)
                ->where('created_at', '>=', $since)
                ->sum('amount'),
            'active_quests' => QuestDefinition::query()->activeAt()->count(),
            'draft_quests' => QuestDefinition::query()->where('status', QuestStatus::Draft->value)->count(),
            'achievements_total' => AchievementDefinition::query()->where('is_active', true)->count(),
            'achievements_unlocked' => UserAchievement::query()->count(),
        ];

        // Aggregate daily XP and task completions in SQL (never loading all rows into memory).
        $xpDailyRaw = XpTransaction::query()
            ->select([
                DB::raw('DATE(created_at) as day'),
                DB::raw('SUM(CASE WHEN amount > 0 THEN amount ELSE 0 END) as xp_sum'),
            ])
            ->where('created_at', '>=', $since)
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('xp_sum', 'day');

        $tasksDailyRaw = Task::query()
            ->select([
                DB::raw('DATE(completed_at) as day'),
                DB::raw('COUNT(*) as task_count'),
            ])
            ->where('status', TaskStatus::Completed->value)
            ->whereNotNull('completed_at')
            ->where('completed_at', '>=', $since)
            ->groupBy(DB::raw('DATE(completed_at)'))
            ->pluck('task_count', 'day');

        $chartLabels = [];
        $chartXp = [];
        $chartTasks = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $dayObj = now()->utc()->subDays($i);
            $dayKey = $dayObj->toDateString();
            $chartLabels[] = $dayObj->format('M j');
            $chartXp[] = (int) ($xpDailyRaw[$dayKey] ?? 0);
            $chartTasks[] = (int) ($tasksDailyRaw[$dayKey] ?? 0);
        }

        $chartData = [
            'labels' => $chartLabels,
            'xp' => $chartXp,
            'tasks' => $chartTasks,
        ];

        $recentLogs = AuditLog::query()
            ->with('actor')
            ->latest('created_at')
            ->limit(10)
            ->get();

        return view('admin.dashboard', compact('metrics', 'chartData', 'recentLogs', 'days'));
    }
}
