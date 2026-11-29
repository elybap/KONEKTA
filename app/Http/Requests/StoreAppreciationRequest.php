<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAppreciationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool { return $this->user() !== null; }
    public function rules(): array
    {
        return [
            'recipient_id'=>'required|exists:users,id|not_in:'.($this->user()?->id),
            'message'=>'required|string|min:3|max:500',
            'help_request_id'=>'nullable|exists:help_requests,id',
        ];
    }
}
