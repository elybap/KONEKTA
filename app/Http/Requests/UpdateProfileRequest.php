<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool { return $this->user() !== null; }
    public function rules(): array
    {
        return [
            'name'=>'required|string|max:100',
            'course'=>'nullable|string|max:120',
            'year_level'=>'nullable|string|max:20',
            'section'=>'nullable|string|max:30',
            'bio'=>'nullable|string|max:1000',
            'avatar'=>'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ];
    }
}
