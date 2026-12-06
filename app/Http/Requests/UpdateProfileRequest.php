<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool { return $this->user() !== null; }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'school_level' => ['required', 'string', Rule::in(User::SCHOOL_LEVELS)],
            'school_name' => 'nullable|string|max:120',
            'bio' => 'nullable|string|max:1000',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:'.config('uploads.avatar_max_kb'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $mb = config('uploads.avatar_max_kb') / 1024;

        return [
            'avatar.max' => 'The profile picture must be '.$mb.' MB or smaller.',
        ];
    }
}
