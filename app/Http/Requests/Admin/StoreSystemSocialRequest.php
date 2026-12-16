<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSystemSocialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'platform' => ['required', Rule::in(array_keys(config('socials.platforms', [])))],
            'label' => ['nullable', 'string', 'max:60', Rule::requiredIf($this->input('platform') === 'custom')],
            'url' => ['required', 'url:http,https', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'url.url' => 'The link must be a full web address starting with https://',
            'label.required' => 'Give the page a name, for example "Our blog".',
        ];
    }
}
