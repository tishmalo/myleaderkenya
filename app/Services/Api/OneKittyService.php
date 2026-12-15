<?php

namespace App\Services\Api;

use App\Models\AspirantContribution;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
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
    private const PROBLEM_CACHE_KEY = 'onekitty:verification-problem';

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

    /**
     * Why OneKitty could not be asked about payments the last time we tried
     * (for example a rejected secret key), or null when lookups work.
     */
    public function verificationProblem(): ?string
    {
        return Cache::get(self::PROBLEM_CACHE_KEY);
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

    /**
     * Looks up the kitty transaction carrying our reference. Returns a
     * normalised array, or null when it cannot be checked or is not there.
     */
    public function findTransaction(string $reference, ?string $checkoutRequestId = null): ?array
    {
        return $this->lookupTransaction($reference, $checkoutRequestId)['transaction'];
    }

    /**
     * Asks OneKitty for the transaction carrying our reference.
     *
     * 'checked' is false when OneKitty could not be asked (no key, a rejected
     * key, a network error), so callers never read "could not check" as
     * "no payment was made".
     *
     * @return array{checked: bool, transaction: ?array}
     */
    public function lookupTransaction(string $reference, ?string $checkoutRequestId = null): array
    {
        if (! $this->canVerify()) {
            return ['checked' => false, 'transaction' => null];
        }

        $items = $this->transactionsMatching($reference);
        if ($items === null) {
            return ['checked' => false, 'transaction' => null];
        }

        $matches = $this->matching($items, $reference);

        // The STK request ID is searchable too; OneKitty filters on it for us.
        if ($matches === [] && $checkoutRequestId) {
            $matches = $this->transactionsMatching($checkoutRequestId);
            if ($matches === null) {
                return ['checked' => false, 'transaction' => null];
            }
        }

        if ($matches === []) {
            return ['checked' => true, 'transaction' => null];
        }

        // Prefer a successful attempt when the payer retried.
        usort($matches, fn ($a, $b) => (strtoupper((string) ($b['status'] ?? '')) === 'SUCCESS') <=> (strtoupper((string) ($a['status'] ?? '')) === 'SUCCESS'));
        $item = $matches[0];

        return ['checked' => true, 'transaction' => [
            'status' => $this->normaliseStatus((string) ($item['status'] ?? '')),
            'amount' => (float) ($item['amount'] ?? 0),
            'currency' => (string) ($item['currency'] ?? 'KES'),
            'transaction_code' => ($item['transaction_code'] ?? null) ?: null,
            'charges' => isset($item['charges']) ? (float) $item['charges'] : null,
            'payment_ref' => ($item['payment_ref'] ?? null) ?: null,
            'kitty_id' => isset($item['kitty_id']) ? (int) $item['kitty_id'] : null,
            'raw' => $item,
        ]];
    }

    /**
     * @return array<int, array>|null null when OneKitty could not be asked
     */
    private function transactionsMatching(string $search): ?array
    {
        try {
            $response = $this->http()
                ->withToken((string) $this->config('secret_key'))
                ->get('/developer/v1/transactions/', [
                    'kitty_id' => (int) $this->config('kitty_id'),
                    'reference' => $search,
                    'type_in_out' => 'IN',
                    'size' => 20,
                ]);
        } catch (ConnectionException $e) {
            Log::warning('OneKitty transaction lookup failed', ['reference' => $search, 'error' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            $message = (string) data_get($response->json(), 'message', '');
            Log::warning('OneKitty transaction lookup rejected', ['reference' => $search, 'http' => $response->status(), 'message' => $message]);

            if (in_array($response->status(), [401, 403], true)) {
                Cache::put(self::PROBLEM_CACHE_KEY, 'OneKitty rejected ONEKITTY_SECRET_KEY ('.($message ?: 'HTTP '.$response->status()).'). '
                    .'Use the sk_live_ secret key of a OneKitty Developer App with the transactions:read scope, '
                    .'whose user is an active delegate on the kitty. Until then payments are confirmed only by the OneKitty callback.', now()->addHours(6));
            }

            return null;
        }

        Cache::forget(self::PROBLEM_CACHE_KEY);

        return (array) data_get($response->json(), 'data.items', []);
    }

    private function matching(array $items, string $reference): array
    {
        return array_values(array_filter($items, fn ($item) => ($item['external_ref'] ?? null) === $reference
            || ($item['payment_ref'] ?? null) === $reference));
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
