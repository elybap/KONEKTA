<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreFeedbackMessageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'name'=>'required|string|max:100',
            'email'=>'required|email|max:255',
            'subject'=>'required|string|max:150',
            'message'=>'required|string|min:10|max:5000',
        ];
    }
}
