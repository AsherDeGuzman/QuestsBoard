<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserQuest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'quest_definition_id',
        'period_start',
        'period_end',
        'progress',
        'completed_at',
        'reward_claimed_at',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'datetime',
            'period_end' => 'datetime',
            'completed_at' => 'datetime',
            'reward_claimed_at' => 'datetime',
            'progress' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function questDefinition(): BelongsTo
    {
        return $this->belongsTo(QuestDefinition::class);
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    public function progressPercent(): int
    {
        $target = max(1, (int) ($this->questDefinition?->target_count ?? 1));

        return (int) min(100, round(($this->progress / $target) * 100));
    }
}
