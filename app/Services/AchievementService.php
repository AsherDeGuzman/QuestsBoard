<?php

namespace App\Services;

use App\Enums\AchievementCriteriaType;
use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\AchievementDefinition;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\UserQuest;
use App\Models\UserStreak;
use App\Notifications\AchievementUnlockedNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AchievementService
{
    public function __construct(
        private readonly XpService $xpService,
    ) {}

    /**
     * Evaluate all active, not-yet-unlocked achievements for the user and award them idempotently.
     *
     * @return list<AchievementDefinition>
     */
    public function evaluate(User $user, ?Carbon $moment = null): array
    {
        $now = ($moment ?? now())->copy()->utc();
        $unlockedAll = [];

        // Up to 2 passes so bonus XP from an achievement can also unlock XP-threshold achievements.
        for ($pass = 0; $pass < 2; $pass++) {
            $alreadyUnlockedIds = UserAchievement::query()
                ->where('user_id', $user->id)
                ->pluck('achievement_definition_id')
                ->all();

            $candidates = AchievementDefinition::query()
                ->active()
                ->when($alreadyUnlockedIds !== [], fn ($q) => $q->whereNotIn('id', $alreadyUnlockedIds))
                ->orderBy('threshold')
                ->get();

            if ($candidates->isEmpty()) {
                break;
            }

            $user->refresh();
            $metrics = $this->computeMetrics($user);
            $unlockedThisPass = [];

            foreach ($candidates as $definition) {
                $currentValue = $metrics[$definition->criteria_type->value] ?? 0;

                if ($currentValue < $definition->threshold) {
                    continue;
                }

                $awarded = DB::transaction(function () use ($user, $definition, $now): bool {
                    $exists = UserAchievement::query()
                        ->where('user_id', $user->id)
                        ->where('achievement_definition_id', $definition->id)
                        ->exists();

                    if ($exists) {
                        return false;
                    }

                    try {
                        UserAchievement::query()->create([
                            'user_id' => $user->id,
                            'achievement_definition_id' => $definition->id,
                            'unlocked_at' => $now,
                        ]);
                    } catch (UniqueConstraintViolationException) {
                        return false;
                    }

                    if ($definition->xp_bonus > 0) {
                        $this->xpService->award(
                            user: $user,
                            amount: $definition->xp_bonus,
                            sourceType: 'achievement',
                            sourceId: $definition->id,
                            reason: "Achievement unlocked: {$definition->name}",
                            idempotencyKey: "achievement_bonus:{$definition->id}:user:{$user->id}",
                            createdAt: $now,
                        );
                    }

                    $user->notify(new AchievementUnlockedNotification($definition));

                    return true;
                });

                if ($awarded) {
                    $unlockedThisPass[] = $definition;
                    $unlockedAll[] = $definition;
                }
            }

            if ($unlockedThisPass === []) {
                break;
            }
        }

        return $unlockedAll;
    }

    /**
     * @return array<string, int>
     */
    public function computeMetrics(User $user): array
    {
        $tasksCompleted = Task::query()
            ->where('user_id', $user->id)
            ->where('status', TaskStatus::Completed->value)
            ->count();

        $highPriorityCompleted = Task::query()
            ->where('user_id', $user->id)
            ->where('status', TaskStatus::Completed->value)
            ->whereIn('priority', [TaskPriority::High->value, TaskPriority::Urgent->value])
            ->count();

        $projectsCompleted = Project::query()
            ->where('user_id', $user->id)
            ->where('status', ProjectStatus::Completed->value)
            ->count();

        $questsCompleted = UserQuest::query()
            ->where('user_id', $user->id)
            ->whereNotNull('completed_at')
            ->count();

        $streak = UserStreak::query()->where('user_id', $user->id)->first();
        $streakDays = $streak ? max((int) $streak->longest_streak, (int) $streak->current_streak) : 0;

        return [
            AchievementCriteriaType::TasksCompleted->value => $tasksCompleted,
            AchievementCriteriaType::HighPriorityCompleted->value => $highPriorityCompleted,
            AchievementCriteriaType::ProjectsCompleted->value => $projectsCompleted,
            AchievementCriteriaType::QuestsCompleted->value => $questsCompleted,
            AchievementCriteriaType::StreakDays->value => $streakDays,
            AchievementCriteriaType::TotalXp->value => (int) $user->total_xp,
        ];
    }
}
