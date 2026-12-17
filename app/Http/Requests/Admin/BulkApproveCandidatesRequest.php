<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class BulkApproveCandidatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccess('aspirants.approve') ?? false;
    }

    public function rules(): array
    {
        return [
            'candidates' => ['required', 'array', 'min:1', 'max:500'],
            'candidates.*' => ['integer', 'distinct', 'exists:candidates,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'candidates.required' => 'Select at least one aspirant to approve.',
        ];
    }
}
