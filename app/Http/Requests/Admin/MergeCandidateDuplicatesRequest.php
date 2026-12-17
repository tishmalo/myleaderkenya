<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class MergeCandidateDuplicatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'keep_id' => ['required', 'integer', 'exists:candidates,id'],
            'merge_ids' => ['required', 'array', 'min:1'],
            'merge_ids.*' => ['integer', 'distinct', 'exists:candidates,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'keep_id.required' => 'Choose which aspirant to keep.',
            'merge_ids.required' => 'Tick at least one other aspirant to merge into the one you keep.',
        ];
    }
}
