<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool { return $this->user()?->isAdmin() ?? false; }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'school_level' => ['nullable', 'string', Rule::in(User::SCHOOL_LEVELS)],
            'school_name' => 'nullable|string|max:120',
            'role' => 'required|in:student,admin',
            'is_active' => 'required|boolean',
        ];
    }
}
