<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CampaignToolPortfolioItemRequest extends FormRequest
{
    /** Kept apart from the package forms' errors on the same page. */
    protected $errorBag = 'portfolio';

    public function authorize(): bool
    {
        return $this->user()?->canAccess('aspirants.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'section' => ['required', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:150'],
            'website_url' => ['required', 'url:http,https', 'max:500'],
            'description' => ['nullable', 'string', 'max:500'],
            'preview_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
            'in_banner' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'website_url.url' => 'Enter the full website link, starting with https://',
        ];
    }
}
