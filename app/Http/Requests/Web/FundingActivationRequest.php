<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

class FundingActivationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pitch' => ['required', 'string', 'min:30', 'max:2000'],
            'goal_amount' => ['nullable', 'integer', 'min:1000', 'max:1000000000'],
        ];
    }
}
