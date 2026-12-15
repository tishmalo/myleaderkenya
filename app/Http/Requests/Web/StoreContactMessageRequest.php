<?php

namespace App\Http\Requests\Web;

use App\Services\Web\RecaptchaService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+() .-]{7,30}$/'],
            'organization' => ['nullable', 'string', 'max:150'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'g-recaptcha-response' => ['nullable', 'string'],
            'company_website' => ['nullable', 'string'],
            '_load_time' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid phone number.',
            'message.min' => 'Please write a little more so we can help.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            // Honeypot field that people never see.
            if (filled($this->input('company_website'))) {
                $validator->errors()->add('message', 'Your message could not be sent. Please try again.');
            }

            // Bots submit within moments of the page loading.
            $loadTime = (int) $this->input('_load_time');
            if ($loadTime > 0 && (now()->getPreciseTimestamp(3) - $loadTime) < 3000) {
                $validator->errors()->add('message', 'That was quick. Please wait a moment and send again.');
            }

            $recaptcha = app(RecaptchaService::class);
            if ($recaptcha->enabled() && ! $recaptcha->verify($this->input('g-recaptcha-response'))) {
                $validator->errors()->add('message', 'Security check failed. Please try again.');
            }
        });
    }
}
