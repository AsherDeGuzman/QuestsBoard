<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'status',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'starts_at' => 'date',
            'ends_at' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function progressPercentage(): int
    {
        $total = $this->tasks_count ?? $this->tasks()->count();
        if ($total === 0) {
            return $this->status === ProjectStatus::Completed ? 100 : 0;
        }

        $completed = $this->completed_tasks_count
            ?? $this->tasks()->where('status', 'completed')->count();

        return (int) round(($completed / $total) * 100);
    }
}
