<?php

namespace App\Http\Requests\Admin;

use App\Models\ContactMessage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccess('contact-messages.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::in(array_keys(ContactMessage::STATUSES))],
            'admin_note' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
