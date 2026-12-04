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
            'xp_reward' => $priority->defaultXp(),
            'completed_at' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => TaskStatus::Completed,
            'completed_at' => now(),
        ]);
    }
}
