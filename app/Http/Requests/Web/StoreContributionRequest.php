<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContributionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'amount' => is_string($this->amount) ? preg_replace('/[^\d]/', '', $this->amount) : $this->amount,
            'anonymous' => $this->boolean('anonymous'),
        ]);
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:'.(int) config('funding.min_contribution', 10), 'max:'.(int) config('funding.max_contribution', 150000)],
            'channel' => ['required', Rule::in(array_keys(config('funding.channels', [])))],
            'phone' => ['required', 'string', 'max:20'],
            'name' => [$this->user() ? 'nullable' : 'required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
            'message' => ['nullable', 'string', 'max:500'],
            'anonymous' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.min' => 'The minimum contribution is KES :min.',
            'amount.max' => 'The maximum contribution is KES :max.',
        ];
    }
}
