<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCandidateWebsiteRequest extends FormRequest
{
    /** Who may change it is checked against the aspirant in the controller. */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'website_url' => ['nullable', 'url:http,https', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'website_url.url' => 'Enter the full website link, starting with https://',
        ];
    }
}
