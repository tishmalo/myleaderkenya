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
 * checkout). OneKitty then POSTs a callback; because that callback is not
 * signed, it is confirmed against the Developer API transaction list when a
 * secret key is configured. OneKitty has no payout API, so withdrawals are
 * paid out by an admin and recorded here by reference.
 */
class OneKittyService
{
    public function isConfigured(): bool
    {
        return filled($this->config('kitty_id')) && filled($this->config('auth_code'));
    }

    public function canVerify(): bool
    {
        return filled($this->config('kitty_id')) && filled($this->config('secret_key'));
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
            'payment_ref' => $data['payment_ref'] ?? ($data['checkout_data']['reference'] ?? null),
            'checkout_url' => $data['checkout_data']['checkout_url'] ?? ($data['checkout_url'] ?? null),
            'raw' => $body,
        ];
    }

    /**
     * Looks up the kitty transaction carrying our reference. Returns a
     * normalised array, or null when it cannot be checked or is not there.
     */
    public function findTransaction(string $reference): ?array
    {
        if (! $this->canVerify()) {
            return null;
        }

        try {
            $response = $this->http()
                ->withToken((string) $this->config('secret_key'))
                ->get('/developer/v1/transactions/', [
                    'kitty_id' => (int) $this->config('kitty_id'),
                    'reference' => $reference,
                    'type_in_out' => 'IN',
                    'size' => 20,
                ]);
        } catch (ConnectionException $e) {
            Log::warning('OneKitty transaction lookup failed', ['reference' => $reference, 'error' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('OneKitty transaction lookup rejected', ['reference' => $reference, 'http' => $response->status()]);

            return null;
        }

        $items = (array) data_get($response->json(), 'data.items', []);
        $matches = array_values(array_filter($items, fn ($item) => ($item['external_ref'] ?? null) === $reference
            || ($item['payment_ref'] ?? null) === $reference));
        if ($matches === []) {
            return null;
        }

        // Prefer a successful attempt when the payer retried.
        usort($matches, fn ($a, $b) => (strtoupper((string) ($b['status'] ?? '')) === 'SUCCESS') <=> (strtoupper((string) ($a['status'] ?? '')) === 'SUCCESS'));
        $item = $matches[0];

        return [
            'status' => $this->normaliseStatus((string) ($item['status'] ?? '')),
            'amount' => (float) ($item['amount'] ?? 0),
            'currency' => (string) ($item['currency'] ?? 'KES'),
            'transaction_code' => $item['transaction_code'] ?? null,
            'charges' => isset($item['charges']) ? (float) $item['charges'] : null,
            'payment_ref' => $item['payment_ref'] ?? null,
            'kitty_id' => isset($item['kitty_id']) ? (int) $item['kitty_id'] : null,
            'raw' => $item,
        ];
    }

    private function normaliseStatus(string $status): string
    {
        return match (strtoupper($status)) {
            'SUCCESS', 'SUCCESSFUL', 'COMPLETED' => 'paid',
            'FAILED', 'CANCELLED', 'CANCELED', 'REVERSED', 'DECLINED', 'EXPIRED' => 'failed',
            default => 'pending',
        };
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
