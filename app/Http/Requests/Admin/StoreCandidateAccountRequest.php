<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class StoreCandidateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccess('aspirants.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'account_email' => ['required', 'email', 'max:255'],
            'account_password' => ['nullable', Password::defaults(), 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'account_email.required' => 'Enter the email address the aspirant will log in with.',
        ];
    }
}
