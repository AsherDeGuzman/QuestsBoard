<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Task;
use App\Models\TaskProof;
use App\Models\User;
use App\Notifications\LevelUpNotification;
use App\Notifications\TaskReviewedNotification;
use App\Notifications\TaskSubmittedForReviewNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TaskCompletionService
{
    public function __construct(
        private readonly XpService $xpService,
        private readonly LevelService $levelService,
        private readonly StreakService $streakService,
        private readonly QuestProgressService $questProgressService,
        private readonly AchievementService $achievementService,
        private readonly AuditLogService $auditLogService,
        private readonly PlatformSettingService $settingService,
    ) {}

    /**
     * Submit a task with completion proof (images/files) for admin review.
     *
     * @param  list<UploadedFile>  $uploadedFiles
     */
    public function submitForReview(
        User $user,
        Task $task,
        array $uploadedFiles = [],
        ?string $submissionNote = null,
        ?Carbon $submittedAt = null,
    ): Task {
        $now = ($submittedAt ?? now())->copy()->utc();
        $storedPaths = [];

        try {
            $updatedTask = DB::transaction(function () use ($user, $task, $uploadedFiles, $submissionNote, $now, &$storedPaths): Task {
                /** @var Task $lockedTask */
                $lockedTask = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();

                if ($lockedTask->user_id !== $user->id) {
                    throw new AuthorizationException('You do not have permission to submit this task for review.');
                }

                if (! $lockedTask->canSubmitForReview()) {
                    throw ValidationException::withMessages([
                        'task' => 'Only pending, in-progress, or revision-requested tasks can be submitted for review.',
                    ]);
                }

                foreach ($uploadedFiles as $file) {
                    $path = $file->store("task-proofs/{$lockedTask->id}", 'local');
                    $storedPaths[] = $path;

                    TaskProof::query()->create([
                        'task_id' => $lockedTask->id,
                        'user_id' => $user->id,
                        'file_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getClientMimeType() ?: $file->getMimeType(),
                        'file_size' => (int) $file->getSize(),
                    ]);
                }

                $proofCount = $lockedTask->proofs()->count();
                if ($proofCount < 1) {
                    throw ValidationException::withMessages([
                        'proofs' => 'Please attach at least one image or file as proof of completion.',
                    ]);
                }

                $lockedTask->status = TaskStatus::PendingReview;
                $lockedTask->submission_note = $submissionNote !== null && trim($submissionNote) !== '' ? trim($submissionNote) : null;
                $lockedTask->submitted_at = $now;
                $lockedTask->reviewed_by = null;
                $lockedTask->reviewed_at = null;
                $lockedTask->review_notes = null;
                $lockedTask->save();

                return $lockedTask;
            });
        } catch (\Throwable $e) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $e;
        }

        $proofCount = $updatedTask->proofs()->count();
        $admins = User::query()
            ->where('role', UserRole::Admin->value)
            ->where('is_active', true)
            ->whereKeyNot($user->id)
            ->get();

        foreach ($admins as $admin) {
            $admin->notify(new TaskSubmittedForReviewNotification($updatedTask, $user, $proofCount));
        }

        return $updatedTask;
    }

    /**
     * Allow a task owner to withdraw a pending submission before an admin reviews it.
     */
    public function withdrawSubmission(User $user, Task $task): Task
    {
        return DB::transaction(function () use ($user, $task): Task {
            /** @var Task $lockedTask */
            $lockedTask = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();

            if ($lockedTask->user_id !== $user->id) {
                throw new AuthorizationException('You do not have permission to withdraw this submission.');
            }

            if ($lockedTask->status === TaskStatus::PendingReview) {
                $lockedTask->status = TaskStatus::InProgress;
                $lockedTask->submitted_at = null;
                $lockedTask->save();
            }

            return $lockedTask;
        });
    }

    /**
     * Approve a submitted task as an administrator: verify admin role & state,
     * assign admin-decided XP reward, mark completed, award XP idempotently,
     * update streak/quests/achievements, notify the owner, and record audit log.
     *
     * @return array<string, mixed>
     */
    public function approve(
        User $admin,
        Task $task,
        int $xpReward,
        ?string $reviewNotes = null,
        ?Carbon $approvedAt = null,
        ?string $ipAddress = null,
        bool $requirePendingReview = true,
        bool $sendNotifications = true,
    ): array {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Only administrators can approve tasks and assign XP.');
        }

        $maxXp = max(1, $this->settingService->getInt('max_task_xp', 200));
        if ($xpReward < 1 || $xpReward > $maxXp) {
            throw ValidationException::withMessages([
                'xp_reward' => "XP reward must be between 1 and {$maxXp}.",
            ]);
        }

        $now = ($approvedAt ?? now())->copy()->utc();

        return DB::transaction(function () use (
            $admin,
            $task,
            $xpReward,
            $reviewNotes,
            $now,
            $ipAddress,
            $requirePendingReview,
            $sendNotifications
        ): array {
            /** @var Task $lockedTask */
            $lockedTask = Task::query()->with('user')->whereKey($task->id)->lockForUpdate()->firstOrFail();
            /** @var User $owner */
            $owner = $lockedTask->user;

            if ($lockedTask->status === TaskStatus::Completed) {
                $owner->refresh();

                return [
                    'task' => $lockedTask,
                    'already_completed' => true,
                    'xp_awarded' => 0,
                    'first_time_reward' => false,
                    'leveled_up' => false,
                    'level_before' => $this->levelService->levelForXp((int) $owner->total_xp),
                    'level_after' => $this->levelService->levelForXp((int) $owner->total_xp),
                    'completed_quests' => [],
                    'unlocked_achievements' => [],
                    'streak' => $this->streakService->summaryForUser($owner, $now),
                    'level_progress' => $this->levelService->progressForXp((int) $owner->total_xp),
                ];
            }

            if ($requirePendingReview && $lockedTask->status !== TaskStatus::PendingReview) {
                throw ValidationException::withMessages([
                    'task' => 'Only tasks currently pending review can be approved.',
                ]);
            }

            $owner->refresh();
            $levelBefore = $this->levelService->levelForXp((int) $owner->total_xp);
            $trimmedNotes = $reviewNotes !== null && trim($reviewNotes) !== '' ? trim($reviewNotes) : null;

            $lockedTask->xp_reward = $xpReward;
            $lockedTask->status = TaskStatus::Completed;
            $lockedTask->completed_at = $now;
            $lockedTask->reviewed_by = $admin->id;
            $lockedTask->reviewed_at = $now;
            $lockedTask->review_notes = $trimmedNotes;
            if ($lockedTask->submitted_at === null) {
                $lockedTask->submitted_at = $now;
            }
            $lockedTask->save();

            // Deterministic idempotency key ensures a task NEVER double-awards XP.
            $xpTransaction = $this->xpService->award(
                user: $owner,
                amount: $xpReward,
                sourceType: 'task',
                sourceId: $lockedTask->id,
                reason: "Task approved by admin: {$lockedTask->title}",
                idempotencyKey: "task_complete:{$lockedTask->id}",
                createdAt: $now,
            );

            $firstTimeReward = $xpTransaction !== null;
            $completedQuests = [];
            $unlockedAchievements = [];

            if ($firstTimeReward) {
                $this->streakService->recordQualifyingActivity($owner, $now);
                $completedQuests = $this->questProgressService->recordTaskCompletion($owner, $lockedTask, $now);
                $unlockedAchievements = $this->achievementService->evaluate($owner, $now);
            }

            $owner->refresh();
            $levelAfter = $this->levelService->levelForXp((int) $owner->total_xp);
            $leveledUp = $levelAfter > $levelBefore;

            if ($sendNotifications) {
                $owner->notify(new TaskReviewedNotification(
                    task: $lockedTask,
                    reviewer: $admin,
                    approved: true,
                    xpAwarded: $xpTransaction?->amount ?? 0,
                    reviewNotes: $trimmedNotes,
                ));

                if ($leveledUp) {
                    $owner->notify(new LevelUpNotification($levelBefore, $levelAfter, (int) $owner->total_xp));
                }
            }

            $this->auditLogService->log(
                actor: $admin,
                action: 'task.approved',
                subjectType: Task::class,
                subjectId: $lockedTask->id,
                metadata: [
                    'task_title' => $lockedTask->title,
                    'owner_user_id' => $owner->id,
                    'xp_awarded' => $xpTransaction?->amount ?? 0,
                    'review_notes' => $trimmedNotes,
                ],
                ipAddress: $ipAddress,
            );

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
                'streak' => $this->streakService->summaryForUser($owner, $now),
                'level_progress' => $this->levelService->progressForXp((int) $owner->total_xp),
            ];
        });
    }

    /**
     * Reject a submitted task (mark Needs Revision) so the user can fix it and resubmit proof.
     */
    public function reject(
        User $admin,
        Task $task,
        string $reviewNotes,
        ?Carbon $rejectedAt = null,
        ?string $ipAddress = null,
    ): Task {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Only administrators can review tasks.');
        }

        $now = ($rejectedAt ?? now())->copy()->utc();

        return DB::transaction(function () use ($admin, $task, $reviewNotes, $now, $ipAddress): Task {
            /** @var Task $lockedTask */
            $lockedTask = Task::query()->with('user')->whereKey($task->id)->lockForUpdate()->firstOrFail();

            if ($lockedTask->status === TaskStatus::Completed) {
                throw ValidationException::withMessages([
                    'task' => 'Completed tasks cannot be rejected.',
                ]);
            }

            if ($lockedTask->status !== TaskStatus::PendingReview) {
                throw ValidationException::withMessages([
                    'task' => 'Only tasks currently pending review can be rejected.',
                ]);
            }

            $trimmedNotes = trim($reviewNotes);

            $lockedTask->status = TaskStatus::Rejected;
            $lockedTask->xp_reward = null;
            $lockedTask->completed_at = null;
            $lockedTask->reviewed_by = $admin->id;
            $lockedTask->reviewed_at = $now;
            $lockedTask->review_notes = $trimmedNotes;
            $lockedTask->save();

            $lockedTask->user->notify(new TaskReviewedNotification(
                task: $lockedTask,
                reviewer: $admin,
                approved: false,
                xpAwarded: 0,
                reviewNotes: $trimmedNotes,
            ));

            $this->auditLogService->log(
                actor: $admin,
                action: 'task.rejected',
                subjectType: Task::class,
                subjectId: $lockedTask->id,
                metadata: [
                    'task_title' => $lockedTask->title,
                    'owner_user_id' => $lockedTask->user_id,
                    'review_notes' => $trimmedNotes,
                ],
                ipAddress: $ipAddress,
            );

            return $lockedTask;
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

            if (in_array($lockedTask->status, [TaskStatus::Archived, TaskStatus::Rejected], true)) {
                $lockedTask->status = TaskStatus::Pending;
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

            if ($lockedTask->status === TaskStatus::Completed) {
                throw ValidationException::withMessages([
                    'task' => 'Admin-verified completed tasks cannot be archived.',
                ]);
            }

            $lockedTask->status = TaskStatus::Archived;
            $lockedTask->save();

            return $lockedTask;
        });
    }
}
