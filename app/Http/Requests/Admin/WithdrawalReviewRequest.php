<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class WithdrawalReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'in:approve,reject,pay'],
            'payout_reference' => ['required_if:action,pay', 'nullable', 'string', 'max:120'],
            'admin_note' => ['required_if:action,reject', 'nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'payout_reference.required_if' => 'Enter the M-Pesa or bank reference of the payout.',
            'admin_note.required_if' => 'Say why the withdrawal is rejected.',
        ];
    }
}
