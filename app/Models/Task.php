<?php

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    use HasFactory;

    /**
     * `user_id`, `xp_reward`, and `completed_at` are set explicitly server-side.
     */
    protected $fillable = [
        'category_id',
        'project_id',
        'title',
        'description',
        'priority',
        'status',
        'due_at',
        'estimated_minutes',
    ];

    protected function casts(): array
    {
        return [
            'priority' => TaskPriority::class,
            'status' => TaskStatus::class,
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
            'estimated_minutes' => 'integer',
            'xp_reward' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function isCompleted(): bool
    {
        return $this->status === TaskStatus::Completed;
    }

    public function isArchived(): bool
    {
        return $this->status === TaskStatus::Archived;
    }

    public function isOverdue(): bool
    {
        return $this->due_at !== null
            && ! $this->isCompleted()
            && ! $this->isArchived()
            && $this->due_at->isPast();
    }
}
