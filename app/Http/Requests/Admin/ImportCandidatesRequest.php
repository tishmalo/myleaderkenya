<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ImportCandidatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:xlsx,csv,txt', 'mimes:xlsx,zip,csv,txt', 'max:20480'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.extensions' => 'Upload an Excel (.xlsx) or CSV file.',
            'file.mimes' => 'Upload an Excel (.xlsx) or CSV file.',
        ];
    }
}
