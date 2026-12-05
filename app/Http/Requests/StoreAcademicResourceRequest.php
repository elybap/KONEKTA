<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAcademicResourceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool { return $this->user() !== null; }
    public function rules(): array
    {
        return [
            'title'=>'required|string|max:120',
            'description'=>'required|string|min:20|max:1000',
            'category'=>'required|string|in:Notes,Reviewers,Presentations,Study Guides,Practice Activities,Other Materials',
            'file'=>'required|file|max:'.config('uploads.resource_max_kb').'|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,png,jpg,jpeg',
        ];
    }

    public function messages(): array
    {
        $mb = config('uploads.resource_max_kb') / 1024;

        return [
            'file.max' => 'The file must be '.$mb.' MB or smaller.',
        ];
    }
}
