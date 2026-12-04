<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    public const ALLOWED_COLORS = [
        'blue' => ['label' => 'Cool Blue', 'bg' => 'bg-blue-500/15', 'text' => 'text-blue-300', 'border' => 'border-blue-500/40', 'dot' => 'bg-blue-400'],
        'teal' => ['label' => 'Teal', 'bg' => 'bg-teal-500/15', 'text' => 'text-teal-300', 'border' => 'border-teal-500/40', 'dot' => 'bg-teal-400'],
        'amber' => ['label' => 'Gold', 'bg' => 'bg-amber-500/15', 'text' => 'text-amber-300', 'border' => 'border-amber-500/40', 'dot' => 'bg-amber-400'],
        'indigo' => ['label' => 'Indigo', 'bg' => 'bg-indigo-500/15', 'text' => 'text-indigo-300', 'border' => 'border-indigo-500/40', 'dot' => 'bg-indigo-400'],
        'emerald' => ['label' => 'Emerald', 'bg' => 'bg-emerald-500/15', 'text' => 'text-emerald-300', 'border' => 'border-emerald-500/40', 'dot' => 'bg-emerald-400'],
        'rose' => ['label' => 'Crimson', 'bg' => 'bg-rose-500/15', 'text' => 'text-rose-300', 'border' => 'border-rose-500/40', 'dot' => 'bg-rose-400'],
        'violet' => ['label' => 'Violet', 'bg' => 'bg-violet-500/15', 'text' => 'text-violet-300', 'border' => 'border-violet-500/40', 'dot' => 'bg-violet-400'],
        'slate' => ['label' => 'Slate', 'bg' => 'bg-slate-600/30', 'text' => 'text-slate-300', 'border' => 'border-slate-500/40', 'dot' => 'bg-slate-400'],
    ];

    public const ALLOWED_ICONS = [
        'folder' => 'Folder',
        'book' => 'Study & Books',
        'code' => 'Code & Build',
        'briefcase' => 'Work & Career',
        'heart' => 'Health & Habits',
        'home' => 'Personal & Home',
        'sparkles' => 'Creative',
        'bolt' => 'Quick Action',
        'shield' => 'Discipline',
        'flag' => 'Milestone',
    ];

    protected $fillable = [
        'name',
        'color',
        'icon',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function isGlobal(): bool
    {
        return $this->user_id === null;
    }

    public function colorStyle(): array
    {
        return self::ALLOWED_COLORS[$this->color] ?? self::ALLOWED_COLORS['blue'];
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->whereNull('user_id')->orWhere('user_id', $user->id);
        });
    }
}
