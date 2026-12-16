<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSystemSocialsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'socials' => ['required', 'array'],
            'socials.*.label' => ['required', 'string', 'max:60'],
            'socials.*.url' => ['nullable', 'url:http,https', 'max:500'],
            'socials.*.is_active' => ['nullable', 'boolean'],
            'socials.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    public function messages(): array
    {
        return [
            'socials.*.url.url' => 'Each link must be a full web address starting with https://',
            'socials.*.label.required' => 'Each social needs a name.',
        ];
    }
}
