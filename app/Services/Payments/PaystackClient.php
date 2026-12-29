<?php

namespace App\Services\Payments;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Thin client for the Paystack Transactions API.
 *   initialize(): start a payment and get the page to send the customer to
 *   verify():     ask Paystack what happened to a payment (never trust the browser's word for it)
 *   isValidWebhookSignature(): check a webhook really came from Paystack
 */
class PaystackClient
{
    public function __construct(
        private ?string $secretKey = null,
        private ?string $baseUrl = null,
        private ?int $timeout = null,
    ) {
        $this->secretKey ??= config('paystack.secret_key');
        $this->baseUrl ??= config('paystack.base_url');
        $this->timeout ??= config('paystack.timeout');
    }

    /** Naira to kobo, the unit Paystack amounts are in. */
    public static function toKobo(float|int|string $naira): int
    {
        return (int) round(((float) $naira) * 100);
    }

    /** A new, unique payment reference. */
    public static function newReference(): string
    {
        return 'RBM-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(6)));
    }

    /**
     * Start a payment. Returns Paystack's data: authorization_url (send the customer there),
     * access_code and reference.
     *
     * @param  array  $metadata  shown in the Paystack dashboard; may include cancel_action (URL)
     */
    public function initialize(string $email, float $amountNaira, string $reference, string $callbackUrl, array $metadata = []): array
    {
        $data = $this->send('post', '/transaction/initialize', [
            'email' => $email,
            'amount' => self::toKobo($amountNaira),
            'currency' => config('paystack.currency', 'NGN'),
            'reference' => $reference,
            'callback_url' => $callbackUrl,
            'metadata' => $metadata,
        ]);

        if (empty($data['authorization_url'])) {
            throw new PaymentGatewayException('Paystack did not return a payment page.');
        }

        return $data;
    }

    /**
     * Paystack's record of the payment with this reference: status (success, failed, abandoned, ...),
     * amount (kobo), currency, id, channel, paid_at, gateway_response, customer, ...
     */
    public function verify(string $reference): array
    {
        return $this->send('get', '/transaction/verify/'.rawurlencode($reference));
    }

    /** Paystack signs each webhook body with HMAC-SHA512 using the secret key. */
    public function isValidWebhookSignature(string $payload, ?string $signature): bool
    {
        if (! $this->secretKey || ! $signature) {
            return false;
        }

        return hash_equals(hash_hmac('sha512', $payload, $this->secretKey), $signature);
    }

    /** Logs only the path and Paystack's message, never customer details. */
    private function send(string $method, string $path, array $body = []): array
    {
        if (! $this->secretKey) {
            throw new PaymentGatewayException('Paystack is not configured (PAYSTACK_SECRET_KEY is missing).');
        }

        try {
            $response = $this->http()->{$method}($this->baseUrl.$path, $method === 'get' ? [] : $body);
        } catch (ConnectionException $e) {
            Log::error('Paystack unreachable', ['path' => $path, 'error' => $e->getMessage()]);
            throw new PaymentGatewayException('Could not reach Paystack.', 0, $e);
        }

        $json = $response->json();
        if ($response->failed() || ! is_array($json) || ($json['status'] ?? false) !== true) {
            Log::warning('Paystack request failed', [
                'path' => $path,
                'http_status' => $response->status(),
                'message' => is_array($json) ? ($json['message'] ?? null) : null,
            ]);
            throw new PaymentGatewayException(is_array($json) && ! empty($json['message']) ? $json['message'] : 'Paystack request failed.');
        }

        return $json['data'] ?? [];
    }

    private function http(): PendingRequest
    {
        return Http::withToken($this->secretKey)
            ->acceptJson()
            ->asJson()
            ->timeout($this->timeout)
            // Retry brief network blips only, never a request Paystack answered.
            ->retry(2, 300, fn ($e) => $e instanceof ConnectionException, throw: false);
    }
}
