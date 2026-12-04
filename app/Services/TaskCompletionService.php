<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Notifications\LevelUpNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TaskCompletionService
{
    public function __construct(
        private readonly XpService $xpService,
        private readonly LevelService $levelService,
        private readonly StreakService $streakService,
        private readonly QuestProgressService $questProgressService,
        private readonly AchievementService $achievementService,
    ) {}

    /**
     * Complete a task atomically: verify ownership & state, mark completed,
     * award XP exactly once, update streak/quests/achievements, and detect level-up.
     *
     * @return array<string, mixed>
     */
    public function complete(User $user, Task $task, ?Carbon $completedAt = null): array
    {
        $now = ($completedAt ?? now())->copy()->utc();

        return DB::transaction(function () use ($user, $task, $now): array {
            /** @var Task $lockedTask */
            $lockedTask = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();

            if ($lockedTask->user_id !== $user->id) {
                throw new AuthorizationException('You do not have permission to complete this task.');
            }

            if ($lockedTask->status === TaskStatus::Completed) {
                $user->refresh();

                return [
                    'task' => $lockedTask,
                    'already_completed' => true,
                    'xp_awarded' => 0,
                    'first_time_reward' => false,
                    'leveled_up' => false,
                    'level_before' => $this->levelService->levelForXp($user->total_xp),
                    'level_after' => $this->levelService->levelForXp($user->total_xp),
                    'completed_quests' => [],
                    'unlocked_achievements' => [],
                    'streak' => $this->streakService->summaryForUser($user, $now),
                    'level_progress' => $this->levelService->progressForXp($user->total_xp),
                ];
            }

            $user->refresh();
            $levelBefore = $this->levelService->levelForXp((int) $user->total_xp);

            $lockedTask->status = TaskStatus::Completed;
            $lockedTask->completed_at = $now;
            $lockedTask->save();

            // Deterministic idempotency key ensures reopening & completing a task NEVER double-awards XP.
            $xpTransaction = $this->xpService->award(
                user: $user,
                amount: (int) $lockedTask->xp_reward,
                sourceType: 'task',
                sourceId: $lockedTask->id,
                reason: "Completed task: {$lockedTask->title}",
                idempotencyKey: "task_complete:{$lockedTask->id}",
                createdAt: $now,
            );

            $firstTimeReward = $xpTransaction !== null;
            $completedQuests = [];
            $unlockedAchievements = [];

            if ($firstTimeReward) {
                $this->streakService->recordQualifyingActivity($user, $now);
                $completedQuests = $this->questProgressService->recordTaskCompletion($user, $lockedTask, $now);
                $unlockedAchievements = $this->achievementService->evaluate($user, $now);
            }

            $user->refresh();
            $levelAfter = $this->levelService->levelForXp((int) $user->total_xp);
            $leveledUp = $levelAfter > $levelBefore;

            if ($leveledUp) {
                $user->notify(new LevelUpNotification($levelBefore, $levelAfter, (int) $user->total_xp));
            }

            return [
                'task' => $lockedTask,
                'already_completed' => false,
                'xp_awarded' => $xpTransaction?->amount ?? 0,
                'first_time_reward' => $firstTimeReward,
                'leveled_up' => $leveledUp,
                'level_before' => $levelBefore,
                'level_after' => $levelAfter,
                'completed_quests' => $completedQuests,
                'unlocked_achievements' => $unlockedAchievements,
                'streak' => $this->streakService->summaryForUser($user, $now),
                'level_progress' => $this->levelService->progressForXp((int) $user->total_xp),
            ];
        });
    }

    public function reopen(User $user, Task $task): Task
    {
        return DB::transaction(function () use ($user, $task): Task {
            /** @var Task $lockedTask */
            $lockedTask = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();

            if ($lockedTask->user_id !== $user->id) {
                throw new AuthorizationException('You do not have permission to reopen this task.');
            }

            if (in_array($lockedTask->status, [TaskStatus::Completed, TaskStatus::Archived], true)) {
                $lockedTask->status = TaskStatus::Pending;
                $lockedTask->completed_at = null;
                $lockedTask->save();
            }

            return $lockedTask;
        });
    }

    public function archive(User $user, Task $task): Task
    {
        return DB::transaction(function () use ($user, $task): Task {
            /** @var Task $lockedTask */
            $lockedTask = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();

            if ($lockedTask->user_id !== $user->id) {
                throw new AuthorizationException('You do not have permission to archive this task.');
            }

            $lockedTask->status = TaskStatus::Archived;
            $lockedTask->save();

            return $lockedTask;
        });
    }
}
