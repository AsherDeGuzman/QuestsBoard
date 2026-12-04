<?php

namespace App\Http\Requests\Auth;

use App\Enums\PersonaType;
use App\Services\OnboardingTaskGeneratorService;
use DateTimeZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $generator = app(OnboardingTaskGeneratorService::class);

        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:40', 'alpha_dash', Rule::unique('users', 'username')],
            'email' => ['required', 'string', 'email', 'max:191', Rule::unique('users', 'email')],
            'timezone' => ['nullable', 'string', Rule::in(DateTimeZone::listIdentifiers())],
            'password' => ['required', 'confirmed', Password::min(8)],
            'persona_type' => ['nullable', 'string', Rule::enum(PersonaType::class)],
            'persona_field' => ['nullable', 'string', Rule::in($generator->allowedFieldKeys())],
            'persona_title' => ['nullable', 'string', 'max:120'],
            'persona_stage' => ['nullable', 'string', Rule::in($generator->allowedStageKeys())],
            'onboarding_goals' => ['nullable', 'array', 'max:6'],
            'onboarding_goals.*' => ['string', Rule::in($generator->allowedGoalKeys())],
            'onboarding_pace' => ['nullable', 'string', Rule::in($generator->allowedPaceKeys())],
        ];
    }
}
