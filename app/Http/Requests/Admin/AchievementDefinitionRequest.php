<?php

namespace App\Http\Requests\Admin;

use App\Enums\AchievementCriteriaType;
use App\Models\AchievementDefinition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AchievementDefinitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $achievementId = $this->route('achievement')?->id;

        return [
            'name' => ['required', 'string', 'min:2', 'max:120', Rule::unique('achievement_definitions', 'name')->ignore($achievementId)],
            'description' => ['required', 'string', 'min:5', 'max:1000'],
            'icon' => ['required', 'string', Rule::in(array_keys(AchievementDefinition::ALLOWED_ICONS))],
            'criteria_type' => ['required', Rule::enum(AchievementCriteriaType::class)],
            'threshold' => ['required', 'integer', 'min:1', 'max:1000000'],
            'xp_bonus' => ['required', 'integer', 'min:0', 'max:5000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
