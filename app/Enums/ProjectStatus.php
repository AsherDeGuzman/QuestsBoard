<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Active = 'active';
    case Completed = 'completed';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Completed => 'Completed',
            self::Archived => 'Archived',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Active => 'bg-blue-500/15 text-blue-300 border-blue-500/40',
            self::Completed => 'bg-teal-500/15 text-teal-300 border-teal-500/40',
            self::Archived => 'bg-slate-800 text-slate-400 border-slate-700',
        };
    }
}
