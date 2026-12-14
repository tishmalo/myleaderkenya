<?php

namespace App\Http\Requests\Admin;

use App\Models\AspirantFundingAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FundingAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');

        return [
            'candidate_id' => [$creating ? 'required' : 'prohibited', 'integer', 'exists:candidates,id'],
            'status' => [$creating ? 'nullable' : 'required', Rule::in(AspirantFundingAccount::STATUSES)],
            'goal_amount' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
