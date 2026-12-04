<?php

namespace App\Enums;

enum QuestObjectiveType: string
{
    case CompleteTasks = 'complete_tasks';
    case CompleteHighPriority = 'complete_high_priority';
    case CompleteBeforeDue = 'complete_before_due';
    case CompleteUrgent = 'complete_urgent';

    public function label(): string
    {
        return match ($this) {
            self::CompleteTasks => 'Complete any tasks',
            self::CompleteHighPriority => 'Complete high or urgent priority tasks',
            self::CompleteBeforeDue => 'Complete tasks before their due date',
            self::CompleteUrgent => 'Complete urgent priority tasks',
        };
    }
}
