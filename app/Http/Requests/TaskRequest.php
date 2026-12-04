<?php

namespace App\Http\Requests;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Category;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TaskRequest extends FormRequest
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
        $user = $this->user();

        $allowedStatuses = $this->isMethod('POST')
            ? [TaskStatus::Pending->value, TaskStatus::InProgress->value]
            : [TaskStatus::Pending->value, TaskStatus::InProgress->value, TaskStatus::Archived->value];

        return [
            'title' => ['required', 'string', 'min:1', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'status' => ['nullable', Rule::in($allowedStatuses)],
            'category_id' => [
                'nullable',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail) use ($user): void {
                    if ($value === null || $value === '') {
                        return;
                    }
                    $exists = Category::query()
                        ->whereKey($value)
                        ->visibleTo($user)
                        ->exists();
                    if (! $exists) {
                        $fail('The selected category is not accessible.');
                    }
                },
            ],
            'project_id' => [
                'nullable',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail) use ($user): void {
                    if ($value === null || $value === '') {
                        return;
                    }
                    $exists = Project::query()
                        ->whereKey($value)
                        ->where('user_id', $user->id)
                        ->exists();
                    if (! $exists) {
                        $fail('The selected project does not belong to your account.');
                    }
                },
            ],
            'due_at' => ['nullable', 'date'],
            'estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
        ];
    }
}
