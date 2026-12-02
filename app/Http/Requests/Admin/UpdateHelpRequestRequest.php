<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateHelpRequestRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool { return $this->user()?->isAdmin() ?? false; }
    public function rules(): array { return ['title'=>'required|string|max:120','subject'=>'required|string|max:50','description'=>'required|string|min:10|max:5000','status'=>'required|in:open,in_progress,resolved']; }
}
