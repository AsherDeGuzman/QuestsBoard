<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminCategoryRequest extends FormRequest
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
        $categoryId = $this->route('category')?->id;

        return [
            'name' => [
                'required',
                'string',
                'min:1',
                'max:80',
                Rule::unique('categories', 'name')
                    ->where(fn ($query) => $query->whereNull('user_id'))
                    ->ignore($categoryId),
            ],
            'color' => ['required', 'string', Rule::in(array_keys(Category::ALLOWED_COLORS))],
            'icon' => ['required', 'string', Rule::in(array_keys(Category::ALLOWED_ICONS))],
        ];
    }
}
