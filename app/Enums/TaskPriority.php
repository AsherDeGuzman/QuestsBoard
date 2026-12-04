<?php

namespace App\Enums;

enum TaskPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Urgent = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Low',
            self::Medium => 'Medium',
            self::High => 'High',
            self::Urgent => 'Urgent',
        };
    }

    public function defaultXp(): int
    {
        return match ($this) {
            self::Low => 10,
            self::Medium => 20,
            self::High => 35,
            self::Urgent => 50,
        };
    }

    public function settingKey(): string
    {
        return 'xp_reward_'.$this->value;
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Low => 'bg-slate-700/70 text-slate-300 border-slate-600',
            self::Medium => 'bg-blue-500/15 text-blue-300 border-blue-500/40',
            self::High => 'bg-amber-500/15 text-amber-300 border-amber-500/40',
            self::Urgent => 'bg-rose-500/15 text-rose-300 border-rose-500/40',
        };
    }
}
