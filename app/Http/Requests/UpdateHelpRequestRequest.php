<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateHelpRequestRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool { return $this->user()?->can('update', $this->route('helpRequest')) ?? false; }
    public function rules(): array
    {
        return [
            'title'=>'required|string|max:120',
            'subject'=>'required|string|in:Math,Science,Programming,English,History,Other',
            'description'=>'required|string|min:10|max:5000',
            'attachment'=>'nullable|file|max:'.config('uploads.resource_max_kb').'|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,png,jpg,jpeg',
        ];
    }

    public function messages(): array
    {
        $mb = config('uploads.resource_max_kb') / 1024;

        return [
            'attachment.max' => 'The attachment must be '.$mb.' MB or smaller.',
        ];
    }
}
