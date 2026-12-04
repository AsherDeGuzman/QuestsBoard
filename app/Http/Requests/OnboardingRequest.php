<?php

namespace App\Http\Requests;

use App\Enums\PersonaType;
use App\Services\OnboardingTaskGeneratorService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OnboardingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $generator = app(OnboardingTaskGeneratorService::class);

        return [
            'persona_type' => ['required', 'string', Rule::enum(PersonaType::class)],
            'persona_field' => ['required', 'string', Rule::in($generator->allowedFieldKeys())],
            'persona_title' => ['nullable', 'string', 'max:120'],
            'persona_stage' => ['nullable', 'string', Rule::in($generator->allowedStageKeys())],
            'onboarding_goals' => ['nullable', 'array', 'max:6'],
            'onboarding_goals.*' => ['string', Rule::in($generator->allowedGoalKeys())],
            'onboarding_pace' => ['required', 'string', Rule::in($generator->allowedPaceKeys())],
        ];
    }
}
