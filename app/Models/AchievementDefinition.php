<?php

namespace App\Models;

use App\Enums\AchievementCriteriaType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AchievementDefinition extends Model
{
    use HasFactory;

    public const ALLOWED_ICONS = [
        'trophy' => 'Trophy',
        'star' => 'Star',
        'flame' => 'Flame',
        'shield' => 'Shield',
        'crown' => 'Crown',
        'bolt' => 'Lightning',
        'flag' => 'Banner',
        'sparkles' => 'Sparkles',
    ];

    protected $fillable = [
        'name',
        'description',
        'icon',
        'criteria_type',
        'threshold',
        'xp_bonus',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'criteria_type' => AchievementCriteriaType::class,
            'threshold' => 'integer',
            'xp_bonus' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function userAchievements(): HasMany
    {
        return $this->hasMany(UserAchievement::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
