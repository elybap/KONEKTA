<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateHelpRequestRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool { return $this->user()?->can('update', $this->route('help_request')) ?? false; }
    public function rules(): array
    {
        return [
            'title'=>'required|string|max:120',
            'subject'=>'required|string|in:Math,Science,Programming,English,History,Other',
            'description'=>'required|string|min:10|max:5000',
            'attachment'=>'nullable|file|max:10240|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,png,jpg,jpeg',
        ];
    }
}
