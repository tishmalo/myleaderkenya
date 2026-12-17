<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateHeroBannersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccess('frontend-pages.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'banners' => ['required', 'array'],
            'banners.*.alt_text' => ['nullable', 'string', 'max:150'],
            'banners.*.is_active' => ['nullable', 'boolean'],
            'banners.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }
}
