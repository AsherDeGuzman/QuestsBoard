<?php

namespace App\Notifications;

use App\Models\Task;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TaskSubmittedForReviewNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Task $task,
        public readonly User $submitter,
        public readonly int $proofCount,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $fileLabel = $this->proofCount === 1 ? '1 proof file' : "{$this->proofCount} proof files";

        return [
            'category' => 'task_review_submitted',
            'icon' => 'clipboard',
            'title' => "Review Requested: {$this->task->title}",
            'message' => "{$this->submitter->name} (@{$this->submitter->username}) submitted {$fileLabel} for admin verification.",
            'task_id' => $this->task->id,
            'action_url' => route('admin.task-reviews.show', $this->task),
        ];
    }
}
