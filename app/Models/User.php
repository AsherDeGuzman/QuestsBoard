<?php

namespace App\Models;

use App\Enums\PersonaType;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Sensitive columns (`role`, `is_active`, `total_xp`) are intentionally excluded
     * from `$fillable` and must only be mutated explicitly by trusted services/admin actions.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'timezone',
        'persona_type',
        'persona_field',
        'persona_title',
        'persona_stage',
        'onboarding_goals',
        'onboarding_pace',
        'onboarding_completed_at',
        'avatar_path',
        'leaderboard_opt_out',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'persona_type' => PersonaType::class,
            'onboarding_goals' => 'array',
            'onboarding_completed_at' => 'datetime',
            'is_active' => 'boolean',
            'leaderboard_opt_out' => 'boolean',
            'total_xp' => 'integer',
        ];
    }

    public function hasCompletedOnboarding(): bool
    {
        return $this->onboarding_completed_at !== null;
    }

    public function personaSummary(): ?string
    {
        if (! $this->persona_type) {
            return null;
        }

        if ($this->persona_title) {
            return $this->persona_type->label().' · '.$this->persona_title;
        }

        return $this->persona_type->label();
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function avatarUrl(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }

        return Storage::disk('public')->url($this->avatar_path);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $initials = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials !== '' ? $initials : 'QB';
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function xpTransactions(): HasMany
    {
        return $this->hasMany(XpTransaction::class);
    }

    public function userQuests(): HasMany
    {
        return $this->hasMany(UserQuest::class);
    }

    public function questDefinitions(): BelongsToMany
    {
        return $this->belongsToMany(QuestDefinition::class, 'user_quests')
            ->withPivot(['period_start', 'period_end', 'progress', 'completed_at', 'reward_claimed_at'])
            ->withTimestamps();
    }

    public function userAchievements(): HasMany
    {
        return $this->hasMany(UserAchievement::class);
    }

    public function achievementDefinitions(): BelongsToMany
    {
        return $this->belongsToMany(AchievementDefinition::class, 'user_achievements')
            ->withPivot(['unlocked_at'])
            ->withTimestamps();
    }

    public function streak(): HasOne
    {
        return $this->hasOne(UserStreak::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_user_id');
    }
}
