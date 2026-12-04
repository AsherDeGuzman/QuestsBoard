<?php

namespace App\Http\Requests\Admin;

use App\Services\PlatformSettingService;
use Illuminate\Foundation\Http\FormRequest;

class ApproveTaskReviewRequest extends FormRequest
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
        $maxXp = max(1, app(PlatformSettingService::class)->getInt('max_task_xp', 200));

        return [
            'xp_reward' => ['required', 'integer', 'min:1', 'max:'.$maxXp],
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxXp = max(1, app(PlatformSettingService::class)->getInt('max_task_xp', 200));

        return [
            'xp_reward.required' => 'Please enter the XP reward to grant for this task.',
            'xp_reward.min' => 'XP reward must be at least 1 XP.',
            'xp_reward.max' => "XP reward cannot exceed the platform cap of {$maxXp} XP.",
        ];
    }
}
