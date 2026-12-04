<?php

namespace Database\Factories;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        $priority = fake()->randomElement(TaskPriority::cases());

        return [
            'user_id' => User::factory(),
            'category_id' => null,
            'project_id' => null,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'priority' => $priority,
            'status' => TaskStatus::Pending,
            'due_at' => now()->addDays(fake()->numberBetween(1, 10)),
            'estimated_minutes' => fake()->randomElement([15, 30, 45, 60, 90]),
            'xp_reward' => null,
            'submission_note' => null,
            'submitted_at' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'review_notes' => null,
            'completed_at' => null,
        ];
    }

    public function pendingReview(): static
    {
        return $this->state(fn () => [
            'status' => TaskStatus::PendingReview,
            'submission_note' => 'Completed all requirements and attached proof.',
            'submitted_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => [
            'status' => TaskStatus::Rejected,
            'reviewed_at' => now(),
            'review_notes' => 'Please upload a clearer screenshot showing the completed output.',
        ]);
    }

    public function completed(?int $xpReward = 25): static
    {
        return $this->state(fn () => [
            'status' => TaskStatus::Completed,
            'xp_reward' => $xpReward,
            'submitted_at' => now()->subHour(),
            'reviewed_at' => now(),
            'completed_at' => now(),
        ]);
    }
}
