<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class FundingPageSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccess('funding.charges') ?? false;
    }

    public function rules(): array
    {
        return [
            'show_charges' => ['nullable', 'boolean'],
            'show_spending_limit' => ['nullable', 'boolean'],
            'spending_notice' => ['nullable', 'string', 'max:1000'],
            'limits' => ['nullable', 'array'],
            'limits.*' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
        ];
    }

    public function attributes(): array
    {
        return ['limits.*' => 'spending limit'];
    }
}
