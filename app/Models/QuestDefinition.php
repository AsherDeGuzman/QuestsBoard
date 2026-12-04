<?php

namespace App\Models;

use App\Enums\QuestObjectiveType;
use App\Enums\QuestPeriodType;
use App\Enums\QuestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class QuestDefinition extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'period_type',
        'objective_type',
        'target_count',
        'xp_reward',
        'starts_at',
        'ends_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'period_type' => QuestPeriodType::class,
            'objective_type' => QuestObjectiveType::class,
            'status' => QuestStatus::class,
            'target_count' => 'integer',
            'xp_reward' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function userQuests(): HasMany
    {
        return $this->hasMany(UserQuest::class);
    }

    public function scopeActiveAt(Builder $query, ?Carbon $moment = null): Builder
    {
        $now = ($moment ?? now())->copy()->utc();

        return $query
            ->where('status', QuestStatus::Active->value)
            ->where(function (Builder $q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    public function isExpiredAt(?Carbon $moment = null): bool
    {
        $now = ($moment ?? now())->copy()->utc();

        return $this->status === QuestStatus::Expired
            || ($this->ends_at !== null && $this->ends_at->lt($now));
    }
}
