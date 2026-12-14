<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWithdrawalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:'.(int) config('funding.min_withdrawal', 100), 'max:100000000'],
            'usage_category' => ['required', Rule::in(array_keys(config('funding.usage_categories', [])))],
            'usage_description' => ['required', 'string', 'min:20', 'max:2000'],
            'payout_method' => ['required', Rule::in(array_keys(config('funding.payout_methods', [])))],
            'payout_account' => ['required', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'usage_category' => 'usage',
            'usage_description' => 'description of how the money will be used',
            'payout_account' => 'payout details',
        ];
    }
}
