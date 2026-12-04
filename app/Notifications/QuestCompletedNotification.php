<?php

namespace App\Notifications;

use App\Models\QuestDefinition;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class QuestCompletedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly QuestDefinition $quest,
        public readonly int $xpAwarded,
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
        return [
            'category' => 'quest_completed',
            'title' => "Quest Complete: {$this->quest->title}",
            'message' => "You finished the {$this->quest->period_type->label()} quest and earned +{$this->xpAwarded} XP.",
            'quest_id' => $this->quest->id,
            'xp_awarded' => $this->xpAwarded,
        ];
    }
}
