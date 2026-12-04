<?php

namespace App\Services;

use App\Enums\QuestObjectiveType;
use App\Enums\QuestPeriodType;
use App\Enums\TaskPriority;
use App\Models\QuestDefinition;
use App\Models\Task;
use App\Models\User;
use App\Models\UserQuest;
use App\Notifications\QuestCompletedNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class QuestProgressService
{
    public function __construct(
        private readonly XpService $xpService,
        private readonly StreakService $streakService,
    ) {}

    /**
     * Compute normalized UTC period boundaries from the user's local timezone.
     *
     * @return array{start: Carbon, end: Carbon}
     */
    public function periodBounds(QuestPeriodType $periodType, string $timezone, ?Carbon $moment = null): array
    {
        $tz = $this->streakService->safeTimezone($timezone);
        $local = ($moment ?? now())->copy()->setTimezone($tz);

        if ($periodType === QuestPeriodType::Daily) {
            $start = $local->copy()->startOfDay()->utc()->setMicrosecond(0);
            $end = $local->copy()->endOfDay()->utc()->setMicrosecond(0);
        } else {
            $start = $local->copy()->startOfWeek(Carbon::MONDAY)->utc()->setMicrosecond(0);
            $end = $local->copy()->endOfWeek(Carbon::SUNDAY)->utc()->setMicrosecond(0);
        }

        return ['start' => $start, 'end' => $end];
    }

    /**
     * Ensure UserQuest records exist for all active challenges in the user's current period.
     *
     * @return Collection<int, UserQuest>
     */
    public function syncActiveQuestsForUser(User $user, ?Carbon $moment = null): Collection
    {
        $now = ($moment ?? now())->copy()->utc();
        $activeDefinitions = QuestDefinition::query()->activeAt($now)->orderBy('period_type')->orderBy('id')->get();
        $records = new Collection();

        foreach ($activeDefinitions as $definition) {
            $bounds = $this->periodBounds($definition->period_type, $user->timezone, $now);
            $periodStartKey = $bounds['start']->format('Y-m-d H:i:s');

            $userQuest = UserQuest::query()
                ->where('user_id', $user->id)
                ->where('quest_definition_id', $definition->id)
                ->where('period_start', $periodStartKey)
                ->first();

            if (! $userQuest) {
                try {
                    $userQuest = UserQuest::query()->create([
                        'user_id' => $user->id,
                        'quest_definition_id' => $definition->id,
                        'period_start' => $periodStartKey,
                        'period_end' => $bounds['end']->format('Y-m-d H:i:s'),
                        'progress' => 0,
                    ]);
                } catch (UniqueConstraintViolationException) {
                    $userQuest = UserQuest::query()
                        ->where('user_id', $user->id)
                        ->where('quest_definition_id', $definition->id)
                        ->where('period_start', $periodStartKey)
                        ->firstOrFail();
                }
            }

            $userQuest->setRelation('questDefinition', $definition);
            $records->push($userQuest);
        }

        return $records;
    }

    /**
     * Update quest progress server-side after a verified first-time task completion.
     *
     * @return list<array{quest: QuestDefinition, xp_awarded: int}>
     */
    public function recordTaskCompletion(User $user, Task $task, ?Carbon $completedAt = null): array
    {
        $now = ($completedAt ?? now())->copy()->utc();
        $userQuests = $this->syncActiveQuestsForUser($user, $now);
        $completedNow = [];

        foreach ($userQuests as $userQuest) {
            /** @var QuestDefinition $definition */
            $definition = $userQuest->questDefinition;

            if (! $this->taskQualifiesForObjective($task, $definition->objective_type, $now)) {
                continue;
            }

            $result = DB::transaction(function () use ($user, $userQuest, $definition, $now): ?array {
                /** @var UserQuest $locked */
                $locked = UserQuest::query()->whereKey($userQuest->id)->lockForUpdate()->firstOrFail();

                if ($locked->completed_at !== null) {
                    return null;
                }

                $locked->progress = min($definition->target_count, (int) $locked->progress + 1);

                if ($locked->progress >= $definition->target_count) {
                    $locked->completed_at = $now;
                    $locked->reward_claimed_at = $now;
                    $locked->save();

                    $idempotencyKey = sprintf(
                        'quest_reward:%d:user:%d:period:%s',
                        $definition->id,
                        $user->id,
                        $locked->period_start->utc()->format('Y-m-d_H:i:s'),
                    );

                    $xpTx = $this->xpService->award(
                        user: $user,
                        amount: $definition->xp_reward,
                        sourceType: 'quest',
                        sourceId: $definition->id,
                        reason: "Completed quest: {$definition->title}",
                        idempotencyKey: $idempotencyKey,
                        createdAt: $now,
                    );

                    if ($xpTx !== null) {
                        $user->notify(new QuestCompletedNotification($definition, $xpTx->amount));

                        return [
                            'quest' => $definition,
                            'xp_awarded' => $xpTx->amount,
                        ];
                    }

                    return null;
                }

                $locked->save();

                return null;
            });

            if ($result !== null) {
                $completedNow[] = $result;
            }
        }

        return $completedNow;
    }

    public function taskQualifiesForObjective(Task $task, QuestObjectiveType $objectiveType, Carbon $completedAt): bool
    {
        return match ($objectiveType) {
            QuestObjectiveType::CompleteTasks => true,
            QuestObjectiveType::CompleteHighPriority => in_array($task->priority, [TaskPriority::High, TaskPriority::Urgent], true),
            QuestObjectiveType::CompleteUrgent => $task->priority === TaskPriority::Urgent,
            QuestObjectiveType::CompleteBeforeDue => $task->due_at !== null && $completedAt->lte($task->due_at),
        };
    }
}
