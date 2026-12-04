<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UploadCvRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route is already behind auth:sanctum
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        // both checks read the file's content, not just its name
        return ['cv' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:5120']];
    }
}
