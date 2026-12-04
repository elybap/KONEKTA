<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAcademicResourceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool { return $this->user()?->isAdmin() ?? false; }
    public function rules(): array { return ['title'=>'required|string|max:120','description'=>'required|string|min:20|max:1000','category'=>'required|in:Notes,Reviewers,Presentations,Study Guides,Practice Activities,Other Materials']; }
}
