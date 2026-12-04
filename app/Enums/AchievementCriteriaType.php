<?php

namespace App\Enums;

enum AchievementCriteriaType: string
{
    case TasksCompleted = 'tasks_completed';
    case StreakDays = 'streak_days';
    case ProjectsCompleted = 'projects_completed';
    case TotalXp = 'total_xp';
    case QuestsCompleted = 'quests_completed';
    case HighPriorityCompleted = 'high_priority_completed';

    public function label(): string
    {
        return match ($this) {
            self::TasksCompleted => 'Tasks Completed',
            self::StreakDays => 'Streak Days',
            self::ProjectsCompleted => 'Projects Completed',
            self::TotalXp => 'Total XP Earned',
            self::QuestsCompleted => 'Quests Completed',
            self::HighPriorityCompleted => 'High/Urgent Tasks Completed',
        };
    }
}
