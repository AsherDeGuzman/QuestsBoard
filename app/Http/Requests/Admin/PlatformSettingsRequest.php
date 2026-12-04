<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PlatformSettingsRequest extends FormRequest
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
            'xp_reward_low' => ['required', 'integer', 'min:1', 'max:500'],
            'xp_reward_medium' => ['required', 'integer', 'min:1', 'max:500'],
            'xp_reward_high' => ['required', 'integer', 'min:1', 'max:500'],
            'xp_reward_urgent' => ['required', 'integer', 'min:1', 'max:500'],
            'max_task_xp' => ['required', 'integer', 'min:10', 'max:1000'],
        ];
    }
}
