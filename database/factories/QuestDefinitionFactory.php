<?php

namespace Database\Factories;

use App\Enums\QuestObjectiveType;
use App\Enums\QuestPeriodType;
use App\Enums\QuestStatus;
use App\Models\QuestDefinition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuestDefinition>
 */
class QuestDefinitionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'description' => fake()->sentence(10),
            'period_type' => QuestPeriodType::Daily,
            'objective_type' => QuestObjectiveType::CompleteTasks,
            'target_count' => 3,
            'xp_reward' => 60,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(30),
            'status' => QuestStatus::Active,
            'created_by' => null,
        ];
    }
}
