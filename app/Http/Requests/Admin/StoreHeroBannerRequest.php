<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreHeroBannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccess('frontend-pages.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'image' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:6144', 'dimensions:min_width=1000,min_height=500'],
            'alt_text' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'image.max' => 'The picture must be 6 MB or smaller.',
            'image.dimensions' => 'Use a wide picture of at least 1000 × 500 pixels (1920 × 1080 looks best).',
        ];
    }
}
