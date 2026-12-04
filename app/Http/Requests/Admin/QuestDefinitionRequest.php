<?php

namespace App\Http\Requests\Admin;

use App\Enums\QuestObjectiveType;
use App\Enums\QuestPeriodType;
use App\Enums\QuestStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuestDefinitionRequest extends FormRequest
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
        return [
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'period_type' => ['required', Rule::enum(QuestPeriodType::class)],
            'objective_type' => ['required', Rule::enum(QuestObjectiveType::class)],
            'target_count' => ['required', 'integer', 'min:1', 'max:100'],
            'xp_reward' => ['required', 'integer', 'min:5', 'max:2000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => array_filter(['nullable', 'date', $this->filled('starts_at') ? 'after:starts_at' : null]),
            'status' => ['required', Rule::enum(QuestStatus::class)],
        ];
    }
}
