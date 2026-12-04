<?php

namespace App\Enums;

enum TaskStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::InProgress => 'In Progress',
            self::Completed => 'Completed',
            self::Archived => 'Archived',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-slate-700/80 text-slate-200 border-slate-600',
            self::InProgress => 'bg-sky-500/15 text-sky-300 border-sky-500/40',
            self::Completed => 'bg-teal-500/15 text-teal-300 border-teal-500/40',
            self::Archived => 'bg-slate-800/90 text-slate-400 border-slate-700',
        };
    }
}
