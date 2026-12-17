<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CandidateFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'candidate' => ['nullable', 'string', 'max:255'],
            'position' => ['nullable'],
            'political_party' => ['nullable'],
            'approval_status' => ['nullable', 'string', 'max:50'],
            'account_claim' => ['nullable', 'string', 'max:50'],
            'import_filter' => ['nullable', 'string', 'max:50'],
            'county' => ['nullable', 'string', 'max:120'],
            'constituency' => ['nullable', 'string', 'max:120'],
            'ward' => ['nullable', 'string', 'max:120'],
            'duplicates' => ['nullable', 'in:only'],
            'include_images' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Export only: whether each row carries the aspirant's photo. Defaults to yes.
     */
    public function includeImages(): bool
    {
        return $this->boolean('include_images', true);
    }

    /**
     * The filters shared by the listing table and the Excel export.
     */
    public function filters(): array
    {
        return collect($this->validated())->except('include_images')->all();
    }
}
