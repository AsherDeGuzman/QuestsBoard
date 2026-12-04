<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LevelUpNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly int $oldLevel,
        public readonly int $newLevel,
        public readonly int $totalXp,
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
            'category' => 'level_up',
            'title' => "Level {$this->newLevel} Reached!",
            'message' => "You advanced from Level {$this->oldLevel} to Level {$this->newLevel} with {$this->totalXp} total XP.",
            'old_level' => $this->oldLevel,
            'new_level' => $this->newLevel,
            'total_xp' => $this->totalXp,
        ];
    }
}
