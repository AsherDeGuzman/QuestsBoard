<?php

namespace App\Notifications;

use App\Models\Task;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TaskReviewedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Task $task,
        public readonly User $reviewer,
        public readonly bool $approved,
        public readonly int $xpAwarded = 0,
        public readonly ?string $reviewNotes = null,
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
        $feedbackSuffix = $this->reviewNotes ? " Admin feedback: {$this->reviewNotes}" : '';

        if ($this->approved) {
            return [
                'category' => 'task_approved',
                'icon' => 'check',
                'title' => "Task Approved: {$this->task->title}",
                'message' => "Verified by {$this->reviewer->name} — marked Completed with +{$this->xpAwarded} XP.{$feedbackSuffix}",
                'task_id' => $this->task->id,
                'xp_awarded' => $this->xpAwarded,
                'action_url' => route('tasks.show', $this->task),
            ];
        }

        return [
            'category' => 'task_rejected',
            'icon' => 'x',
            'title' => "Revision Requested: {$this->task->title}",
            'message' => "Reviewed by {$this->reviewer->name} — not yet approved as completed.{$feedbackSuffix}",
            'task_id' => $this->task->id,
            'xp_awarded' => 0,
            'action_url' => route('tasks.show', $this->task),
        ];
    }
}
