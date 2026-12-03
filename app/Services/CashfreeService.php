<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class CashfreeService
{
    /**
     * Create a new Cashfree service instance.
     */
    public function __construct(
        protected ?string $appId = null,
        protected ?string $secretKey = null,
        protected ?string $apiVersion = null,
        protected ?string $baseUrl = null,
        protected ?string $webhookSecret = null,
    ) {
        $this->appId = $appId ?? (string) config('services.cashfree.app_id', '');
        $this->secretKey = $secretKey ?? (string) config('services.cashfree.secret_key', '');
        $this->apiVersion = $apiVersion ?? (string) config('services.cashfree.api_version', '2023-08-01');
        $this->baseUrl = rtrim($baseUrl ?? (string) config('services.cashfree.base_url', 'https://sandbox.cashfree.com/pg'), '/');
        $this->webhookSecret = $webhookSecret ?? (string) (config('services.cashfree.webhook_secret') ?: $this->secretKey);
    }

    /**
     * Determine whether Cashfree credentials are configured.
     */
    public function isConfigured(): bool
    {
        return $this->appId !== '' && $this->secretKey !== '';
    }

    /**
     * Get the configured Cashfree base URL.
     */
    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * Get the normalized Cashfree SDK environment flag ("SANDBOX" or "PRODUCTION").
     */
    public function getEnvironment(): string
    {
        $env = strtoupper((string) config('services.cashfree.env', 'sandbox'));

        return $env === 'PRODUCTION' ? 'PRODUCTION' : 'SANDBOX';
    }

    /**
     * Create a Cashfree PG order and return session & redirect details.
     *
     * @return array{
     *     success: bool,
     *     cf_order_id: ?string,
     *     payment_session_id: ?string,
     *     redirect_url: ?string,
     *     request_payload: array<string, mixed>,
     *     raw_response: array<string, mixed>,
     *     error: ?string,
     *     status: ?int
     * }
     */
    public function createOrder(Order $order, User $customer, string $returnUrl, ?string $notifyUrl = null): array
    {
        $requestPayload = [
            'order_id' => $order->order_number,
            'order_amount' => round((float) $order->grand_total, 2),
            'order_currency' => 'INR',
            'customer_details' => [
                'customer_id' => 'cust_' . $customer->id,
                'customer_name' => $customer->name ?: 'BuilDeck Customer',
                'customer_email' => $customer->email ?: "customer{$customer->id}@buildeck.in",
                'customer_phone' => $order->delivery_mobile,
            ],
            'order_meta' => array_filter([
                'return_url' => $returnUrl,
                'notify_url' => $notifyUrl,
            ]),
        ];

        if (! $this->isConfigured()) {
            return [
                'success' => false,
                'cf_order_id' => null,
                'payment_session_id' => null,
                'redirect_url' => null,
                'request_payload' => $requestPayload,
                'raw_response' => [],
                'error' => 'Cashfree payment gateway credentials are not configured.',
                'status' => null,
            ];
        }

        try {
            $response = Http::withHeaders($this->headers())
                ->acceptJson()
                ->post("{$this->baseUrl}/orders", $requestPayload);

            $rawResponse = is_array($response->json()) ? $response->json() : [];

            if ($response->successful()) {
                $paymentSessionId = $rawResponse['payment_session_id'] ?? null;
                $redirectUrl = $rawResponse['payments']['url']
                    ?? $rawResponse['payment_link']
                    ?? ($paymentSessionId ? "{$this->baseUrl}/view/sessions/checkout/{$paymentSessionId}" : null);

                return [
                    'success' => true,
                    'cf_order_id' => isset($rawResponse['cf_order_id']) ? (string) $rawResponse['cf_order_id'] : null,
                    'payment_session_id' => is_string($paymentSessionId) ? $paymentSessionId : null,
                    'redirect_url' => is_string($redirectUrl) ? $redirectUrl : null,
                    'request_payload' => $requestPayload,
                    'raw_response' => $rawResponse,
                    'error' => null,
                    'status' => $response->status(),
                ];
            }

            $errorMessage = (string) ($rawResponse['message'] ?? $response->body());
            Log::warning('Cashfree createOrder failed.', [
                'order_number' => $order->order_number,
                'status' => $response->status(),
                'error' => $errorMessage,
            ]);

            return [
                'success' => false,
                'cf_order_id' => null,
                'payment_session_id' => null,
                'redirect_url' => null,
                'request_payload' => $requestPayload,
                'raw_response' => $rawResponse,
                'error' => $errorMessage,
                'status' => $response->status(),
            ];
        } catch (Throwable $exception) {
            Log::error('Cashfree createOrder exception.', [
                'order_number' => $order->order_number,
                'message' => $exception->getMessage(),
            ]);

            return [
                'success' => false,
                'cf_order_id' => null,
                'payment_session_id' => null,
                'redirect_url' => null,
                'request_payload' => $requestPayload,
                'raw_response' => [],
                'error' => $exception->getMessage(),
                'status' => null,
            ];
        }
    }

    /**
     * Fetch authoritative order payment status from Cashfree PG API.
     *
     * @return array{
     *     success: bool,
     *     order_status: ?string,
     *     is_paid: bool,
     *     raw_response: array<string, mixed>,
     *     error: ?string,
     *     status: ?int
     * }
     */
    public function getOrderStatus(string $orderNumber): array
    {
        if (! $this->isConfigured()) {
            return [
                'success' => false,
                'order_status' => null,
                'is_paid' => false,
                'raw_response' => [],
                'error' => 'Cashfree payment gateway credentials are not configured.',
                'status' => null,
            ];
        }

        try {
            $response = Http::withHeaders($this->headers())
                ->acceptJson()
                ->get("{$this->baseUrl}/orders/{$orderNumber}");

            $rawResponse = is_array($response->json()) ? $response->json() : [];

            if ($response->successful()) {
                $cfStatus = strtoupper((string) ($rawResponse['order_status'] ?? ''));

                return [
                    'success' => true,
                    'order_status' => $cfStatus !== '' ? $cfStatus : null,
                    'is_paid' => $cfStatus === 'PAID',
                    'raw_response' => $rawResponse,
                    'error' => null,
                    'status' => $response->status(),
                ];
            }

            return [
                'success' => false,
                'order_status' => null,
                'is_paid' => false,
                'raw_response' => $rawResponse,
                'error' => (string) ($rawResponse['message'] ?? $response->body()),
                'status' => $response->status(),
            ];
        } catch (Throwable $exception) {
            return [
                'success' => false,
                'order_status' => null,
                'is_paid' => false,
                'raw_response' => [],
                'error' => $exception->getMessage(),
                'status' => null,
            ];
        }
    }

    /**
     * Verify Cashfree webhook HMAC-SHA256 signature.
     */
    public function verifyWebhookSignature(string $timestamp, string $rawBody, string $signature): bool
    {
        if ($this->webhookSecret === '' || $timestamp === '' || $signature === '') {
            return false;
        }

        $expected = base64_encode(hash_hmac('sha256', $timestamp . $rawBody, $this->webhookSecret, true));

        return hash_equals($expected, $signature);
    }

    /**
     * Build standard Cashfree PG API request headers.
     *
     * @return array<string, string>
     */
    protected function headers(): array
    {
        return [
            'x-client-id' => $this->appId,
            'x-client-secret' => $this->secretKey,
            'x-api-version' => $this->apiVersion,
        ];
    }
}
