<?php

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    use HasFactory;

    /**
     * `user_id`, `xp_reward`, `completed_at`, and admin review fields are set explicitly server-side.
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
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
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

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function proofs(): HasMany
    {
        return $this->hasMany(TaskProof::class)->latest('id');
    }

    public function isCompleted(): bool
    {
        return $this->status === TaskStatus::Completed;
    }

    public function isPendingReview(): bool
    {
        return $this->status === TaskStatus::PendingReview;
    }

    public function isRejected(): bool
    {
        return $this->status === TaskStatus::Rejected;
    }

    public function isArchived(): bool
    {
        return $this->status === TaskStatus::Archived;
    }

    public function canSubmitForReview(): bool
    {
        return in_array($this->status, [
            TaskStatus::Pending,
            TaskStatus::InProgress,
            TaskStatus::Rejected,
        ], true);
    }

    public function isOverdue(): bool
    {
        return $this->due_at !== null
            && ! $this->isCompleted()
            && ! $this->isPendingReview()
            && ! $this->isArchived()
            && $this->due_at->isPast();
    }
}
