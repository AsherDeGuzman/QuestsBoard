<?php

namespace App\Notifications;

use App\Models\AchievementDefinition;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AchievementUnlockedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly AchievementDefinition $achievement,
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
        $bonusText = $this->achievement->xp_bonus > 0
            ? " (+{$this->achievement->xp_bonus} bonus XP)"
            : '';

        return [
            'category' => 'achievement_unlocked',
            'title' => "Achievement Unlocked: {$this->achievement->name}",
            'message' => "{$this->achievement->description}{$bonusText}",
            'achievement_id' => $this->achievement->id,
            'icon' => $this->achievement->icon,
            'xp_bonus' => $this->achievement->xp_bonus,
        ];
    }
}
