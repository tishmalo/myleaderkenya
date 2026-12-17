<?php

namespace App\Services\Api;

use App\Models\AspirantContribution;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Client for the OneKitty kitty that collects aspirant contributions.
 *
 * Payments go in through POST /kitty/api/contribute/ (STK push or hosted
 * checkout). When the payment completes or fails, OneKitty POSTs a
 * CallbackPayloadOnekitty to our callback URL; that callback alone decides
 * the contribution's status. OneKitty has no payout API, so withdrawals are
 * paid out by an admin and recorded here by reference.
 */
class OneKittyService
{

    public function isConfigured(): bool
    {
        return filled($this->config('kitty_id')) && filled($this->config('auth_code'));
    }

    public function kittyId(): ?int
    {
        return filled($this->config('kitty_id')) ? (int) $this->config('kitty_id') : null;
    }

    public function callbackToken(): ?string
    {
        return filled($this->config('callback_token')) ? (string) $this->config('callback_token') : null;
    }

    /**
     * Converts 07XX / 01XX / +254 numbers to the 2547XXXXXXXX form OneKitty uses.
     */
    public static function normalizePhone(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if (preg_match('/^0([17]\d{8})$/', $digits, $m)) {
            return '254'.$m[1];
        }
        if (preg_match('/^254([17]\d{8})$/', $digits)) {
            return $digits;
        }
        if (preg_match('/^([17]\d{8})$/', $digits, $m)) {
            return '254'.$m[1];
        }

        return null;
    }

    /**
     * Starts a payment. Returns ['payment_ref' => ?string, 'checkout_url' => ?string, 'raw' => array].
     *
     * @throws ValidationException with a message safe to show the contributor
     */
    public function contribute(AspirantContribution $contribution, ?string $redirectUrl = null): array
    {
        if (! $this->isConfigured()) {
            throw ValidationException::withMessages(['amount' => 'Contributions are not available right now. Please try again later.']);
        }

        [$first, $second] = $this->splitName($contribution->contributor_name);
        $isCheckout = $contribution->channel === 'checkout';
        $payload = array_filter([
            'auth_code' => (string) $this->config('auth_code'),
            'kitty_id' => (int) $this->config('kitty_id'),
            'amount' => (int) round((float) $contribution->amount),
            'phone_number' => $contribution->contributor_phone,
            'country_code' => 'KE',
            'currency_code' => $contribution->currency ?: 'KES',
            'channel_code' => (int) config('funding.channels.'.$contribution->channel.'.code', 0),
            'first_name' => $first,
            'second_name' => $second,
            'payer_email' => $contribution->contributor_email,
            'payment_ref' => $contribution->reference,
            'external_ref' => $contribution->reference,
            'show_names' => ! $contribution->is_anonymous,
            'show_number' => false,
            'is_checkout' => $isCheckout,
            'redirect_url' => $isCheckout ? $redirectUrl : null,
        ], fn ($value) => $value !== null && $value !== '');

        try {
            $response = $this->http()->post('/kitty/api/contribute/', $payload);
        } catch (ConnectionException $e) {
            Log::warning('OneKitty contribute request failed', ['reference' => $contribution->reference, 'error' => $e->getMessage()]);
            throw ValidationException::withMessages(['amount' => 'We could not reach the payment service. Please try again.']);
        }

        $body = (array) $response->json();
        if (! $response->successful() || ($body['status'] ?? false) !== true) {
            Log::warning('OneKitty contribute request rejected', [
                'reference' => $contribution->reference,
                'http' => $response->status(),
                'message' => $body['message'] ?? null,
            ]);
            $message = is_string($body['message'] ?? null) && $response->status() < 500
                ? $body['message']
                : 'The payment could not be started. Please try again.';
            throw ValidationException::withMessages(['amount' => $message]);
        }

        $data = (array) ($body['data'] ?? []);

        return [
            'payment_ref' => ($data['payment_ref'] ?? null) ?: (($data['checkout_data']['reference'] ?? null) ?: null),
            'checkout_url' => ($data['checkout_data']['checkout_url'] ?? null) ?: (($data['checkout_url'] ?? null) ?: null),
            'checkout_request_id' => ($data['checkout_request_id'] ?? null) ?: (($data['checkout_data']['checkout_request_id'] ?? null) ?: null),
            'raw' => $body,
        ];
    }

    private function splitName(string $name): array
    {
        $parts = preg_split('/\s+/', trim($name), 2) ?: [];

        return [$parts[0] ?? 'Supporter', $parts[1] ?? ($parts[0] ?? 'Supporter')];
    }

    private function http()
    {
        return Http::baseUrl(rtrim((string) $this->config('base_url'), '/'))
            ->acceptJson()
            ->asJson()
            ->timeout(max(5, (int) $this->config('timeout', 30)));
    }

    private function config(string $key, mixed $default = null): mixed
    {
        return config('services.onekitty.'.$key, $default);
    }
}
