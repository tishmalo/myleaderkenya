<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class CandidateStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'nick_name' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'position_id' => 'required|exists:positions,id',
            'political_party_id' => 'nullable|exists:political_parties,id',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'cover_photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'campaign_video_url' => ['nullable', 'url', 'max:255', 'regex:/^https?:\/\/(www\.)?(youtube\.com|youtu\.be)\//i'],
            'campaign_song_url' => ['nullable', 'url', 'max:255', 'regex:/^https?:\/\/(www\.)?(youtube\.com|youtu\.be)\//i'],
            'campaign_skiza_audio' => 'nullable|file|mimes:mp3,wav,m4a,aac,ogg|max:20480',
            'campaign_poster' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'about' => 'nullable|string',
            'facebook_url' => 'nullable|url|max:255',
            'x_url' => 'nullable|url|max:255',
            'instagram_url' => 'nullable|url|max:255',
            'tiktok_url' => 'nullable|url|max:255',
            'linkedin_url' => 'nullable|url|max:255',
            'palscity_url' => 'nullable|url|max:255',
            'website_url' => 'nullable|url:http,https|max:500',
            'youtube_url' => 'nullable|url|max:255',
            'whatsapp_group_url' => 'nullable|url|max:255',
            'country' => 'nullable|string',
            'county' => 'nullable|string',
            'constituency' => 'nullable|string',
            'ward' => 'nullable|string',
            'support_contacts' => ['nullable', 'array'],
            'support_contacts.*.id' => ['nullable', 'integer'],
            'support_contacts.*.support_group_type_id' => ['nullable', 'exists:support_group_types,id'],
            'support_contacts.*.name' => ['nullable', 'string', 'max:255'],
            'support_contacts.*.email' => ['nullable', 'email', 'max:255'],
            'support_contacts.*.phone' => ['nullable', 'string', 'max:50', 'regex:/^[0-9+() .-]+$/'],
            'sms_enabled' => 'nullable|boolean',
            'sms_provider' => 'nullable|in:infobip',
            'sms_base_url' => 'nullable|url|max:255',
            'sms_sender_name' => 'nullable|string|max:50',
            'sms_username' => 'nullable|string|max:255',
            'sms_password' => 'nullable|string|max:500',
            'create_account' => ['nullable', 'boolean'],
            'account_email' => ['nullable', 'required_if:create_account,1', 'email', 'max:255'],
            'account_password' => ['nullable', Password::defaults(), 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'account_email.required_if' => 'Enter the email address the aspirant will log in with.',
        ];
    }

    public function wantsAccount(): bool
    {
        return $this->boolean('create_account');
    }

    /**
     * The aspirant profile fields, without the login account fields.
     */
    public function candidateData(): array
    {
        return collect($this->validated())
            ->except(['create_account', 'account_email', 'account_password', 'account_password_confirmation'])
            ->all();
    }

    protected function prepareForValidation(): void
    {
        // The login email defaults to the aspirant's contact email.
        if ($this->boolean('create_account') && blank($this->input('account_email')) && filled($this->input('email'))) {
            $this->merge(['account_email' => $this->input('email')]);
        }
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->wantsAccount()
                && filled($this->input('account_email'))
                && ! $validator->errors()->has('account_email')
                && User::query()->where('email_hash', hash('sha256', Str::lower(trim((string) $this->input('account_email')))))->exists()) {
                $validator->errors()->add('account_email', 'An account already uses this email address. Use a different email, or ask that user to claim the profile.');
            }

            foreach ((array) $this->input('support_contacts', []) as $index => $contact) {
                $hasAny = filled($contact['support_group_type_id'] ?? null)
                    || filled($contact['name'] ?? null)
                    || filled($contact['email'] ?? null)
                    || filled($contact['phone'] ?? null);

                if (! $hasAny) {
                    continue;
                }

                if (blank($contact['support_group_type_id'] ?? null)) {
                    $validator->errors()->add("support_contacts.$index.support_group_type_id", 'Choose a support group.');
                }

                if (blank($contact['name'] ?? null)) {
                    $validator->errors()->add("support_contacts.$index.name", 'Enter the support contact name.');
                }

                if (blank($contact['email'] ?? null) && blank($contact['phone'] ?? null)) {
                    $validator->errors()->add("support_contacts.$index.phone", 'Enter an email or phone for each support contact.');
                }
            }
        });
    }
}
