<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

class WithdrawalReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'receipt' => ['nullable', 'required_without:note', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:'.(int) config('funding.receipt_max_kb', 5120)],
            'note' => ['nullable', 'required_without:receipt', 'string', 'max:500'],
        ];
    }
}
