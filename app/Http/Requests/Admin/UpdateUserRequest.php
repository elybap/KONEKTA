<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool { return $this->user()?->isAdmin() ?? false; }
    public function rules(): array
    {
        return [
            'name'=>'required|string|max:100',
            'course'=>'nullable|string|max:120',
            'year_level'=>'nullable|string|max:20',
            'section'=>'nullable|string|max:30',
            'role'=>'required|in:student,admin',
            'is_active'=>'required|boolean',
        ];
    }
}
