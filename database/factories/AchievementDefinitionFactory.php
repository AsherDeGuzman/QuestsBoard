<?php

namespace Database\Factories;

use App\Enums\AchievementCriteriaType;
use App\Models\AchievementDefinition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AchievementDefinition>
 */
class AchievementDefinitionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->sentence(8),
            'icon' => 'trophy',
            'criteria_type' => AchievementCriteriaType::TasksCompleted,
            'threshold' => 1,
            'xp_bonus' => 25,
            'is_active' => true,
        ];
    }
}
