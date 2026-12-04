<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\TaskProof;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskProof>
 */
class TaskProofFactory extends Factory
{
    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'user_id' => User::factory(),
            'file_path' => 'task-proofs/'.fake()->uuid().'.png',
            'original_name' => 'proof-screenshot.png',
            'mime_type' => 'image/png',
            'file_size' => fake()->numberBetween(12000, 350000),
        ];
    }
}
