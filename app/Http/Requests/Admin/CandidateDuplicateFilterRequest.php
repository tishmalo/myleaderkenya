<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CandidateDuplicateFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'position' => ['nullable', 'integer'],
            'county' => ['nullable', 'string', 'max:120'],
            'source' => ['nullable', 'in:imported'],
            'show_reviewed' => ['nullable', 'boolean'],
            'view' => ['nullable', 'in:scan'],
            'reason' => ['nullable', 'in:'.implode(',', array_keys(\App\Models\CandidateDuplicateScanGroup::REASONS))],
        ];
    }

    public function filters(): array
    {
        return $this->validated();
    }
}
