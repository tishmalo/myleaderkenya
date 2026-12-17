<?php

namespace App\Http\Requests\Web;

use App\Services\Web\AspirantFundingService;
use App\Services\Web\AspirantWorkspaceService;
use Illuminate\Foundation\Http\FormRequest;

class FundingActivationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'pitch' => ['required', 'string', 'min:30', 'max:2000'],
            'goal_amount' => ['nullable', 'integer', 'min:1000', 'max:1000000000'],
        ];

        // A new request is sent with the signed Code of Conduct and Funds Undertaking.
        $candidate = $this->user() ? app(AspirantWorkspaceService::class)->candidateForUser($this->user()) : null;
        if ($candidate && app(AspirantFundingService::class)->needsAgreement($candidate)) {
            $rules['agreement_accepted'] = ['accepted'];
            $rules['signature_name'] = ['required', 'string', 'min:3', 'max:120', 'regex:/\pL.*\s+.*\pL/u'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'agreement_accepted.accepted' => 'Tick the box to confirm you have read and agree to the Code of Conduct and Funds Undertaking.',
            'signature_name.required' => 'Type your full name to sign the undertaking.',
            'signature_name.regex' => 'Type your full name (first and last name) to sign the undertaking.',
        ];
    }
}
