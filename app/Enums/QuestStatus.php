<?php

namespace App\Enums;

enum QuestStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Expired = 'expired';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Active => 'Active',
            self::Expired => 'Expired',
            self::Archived => 'Archived',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-700/80 text-slate-300 border-slate-600',
            self::Active => 'bg-teal-500/15 text-teal-300 border-teal-500/40',
            self::Expired => 'bg-amber-500/15 text-amber-300 border-amber-500/40',
            self::Archived => 'bg-slate-800 text-slate-400 border-slate-700',
        };
    }
}
