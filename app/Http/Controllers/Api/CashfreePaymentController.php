<?php

namespace App\Http\Controllers\Api;

use App\Events\OrderPaid;
use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Order;
use App\Services\CashfreeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashfreePaymentController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected CashfreeService $cashfreeService,
    ) {
    }

    /**
     * Handle Cashfree hosted checkout return URL redirect.
     *
     * GET /api/customer/payments/cashfree/callback?order_id={order_number}
     */
    public function callback(Request $request): JsonResponse|RedirectResponse
    {
        $orderNumber = trim((string) $request->query('order_id', ''));

        if ($orderNumber === '') {
            return response()->json([
                'res' => 'error',
                'msg' => 'Missing order_id in Cashfree callback.',
                'data' => [],
            ], 422);
        }

        $order = Order::where('order_number', $orderNumber)->first();

        if (! $order) {
            return response()->json([
                'res' => 'error',
                'msg' => 'Order not found.',
                'data' => [],
            ], 404);
        }

        $statusResult = $this->cashfreeService->getOrderStatus($order->order_number);

        if ($statusResult['success'] && $statusResult['is_paid']) {
            $order = $this->markOrderAsPaid($order, $statusResult['raw_response']);
        } elseif ($statusResult['success'] && in_array($statusResult['order_status'], ['EXPIRED', 'TERMINATED', 'CANCELLED'], true)) {
            $this->markOrderAsFailed($order, $statusResult['raw_response']);
            $order->refresh();
        }

        if ($request->expectsJson() || $request->query('format') === 'json') {
            return response()->json([
                'res' => $order->payment_status === 'paid' ? 'success' : 'pending',
                'msg' => $order->payment_status === 'paid'
                    ? 'Payment verified and order confirmed.'
                    : 'Payment is currently ' . $order->payment_status . '.',
                'data' => [
                    'order_number' => $order->order_number,
                    'payment_status' => $order->payment_status,
                    'order_status' => $order->order_status,
                    'grand_total' => $order->grand_total,
                ],
            ]);
        }

        return redirect()->away(
            'buildeck://payment-result?order_number=' . urlencode($order->order_number)
            . '&status=' . urlencode($order->payment_status)
        );
    }

    /**
     * Handle Cashfree server-to-server webhook notifications.
     *
     * POST /api/webhooks/cashfree
     */
    public function webhook(Request $request): JsonResponse
    {
        $timestamp = (string) $request->header('x-webhook-timestamp', '');
        $signature = (string) $request->header('x-webhook-signature', '');
        $rawBody = $request->getContent();

        if (! $this->cashfreeService->verifyWebhookSignature($timestamp, $rawBody, $signature)) {
            return response()->json([
                'res' => 'error',
                'msg' => 'Invalid Cashfree webhook signature.',
            ], 401);
        }

        $payload = $request->all();
        $orderNumber = (string) data_get($payload, 'data.order.order_id', '');
        $orderStatus = strtoupper((string) data_get($payload, 'data.order.order_status', ''));
        $paymentStatus = strtoupper((string) data_get($payload, 'data.payment.payment_status', ''));

        if ($orderNumber === '') {
            return response()->json([
                'res' => 'error',
                'msg' => 'Missing order_id in webhook payload.',
            ], 422);
        }

        $order = Order::where('order_number', $orderNumber)->first();

        if (! $order) {
            return response()->json([
                'res' => 'error',
                'msg' => 'Order not found.',
            ], 404);
        }

        if ($orderStatus === 'PAID' || $paymentStatus === 'SUCCESS') {
            $this->markOrderAsPaid($order, $payload);
        } elseif ($paymentStatus === 'FAILED' || in_array($orderStatus, ['EXPIRED', 'TERMINATED', 'CANCELLED'], true)) {
            $this->markOrderAsFailed($order, $payload);
        }

        return response()->json([
            'res' => 'success',
            'msg' => 'Webhook processed.',
        ]);
    }

    /**
     * Check current payment status for an authenticated customer's order.
     *
     * GET /api/customer/orders/{orderNumber}/payment-status
     */
    public function status(Request $request, string $orderNumber): JsonResponse
    {
        $order = Order::with('latestPaymentTransaction')
            ->where('user_id', $request->user()->id)
            ->where('order_number', $orderNumber)
            ->first();

        if (! $order) {
            return response()->json([
                'auth_status' => true,
                'res' => 'error',
                'msg' => 'Order not found.',
                'token_type' => 'Bearer',
                'data' => [],
            ], 404);
        }

        if ($order->payment_status === 'pending' && $this->cashfreeService->isConfigured()) {
            $statusResult = $this->cashfreeService->getOrderStatus($order->order_number);

            if ($statusResult['success'] && $statusResult['is_paid']) {
                $order = $this->markOrderAsPaid($order, $statusResult['raw_response']);
            }
        }

        return response()->json([
            'auth_status' => true,
            'res' => 'success',
            'msg' => 'Order payment status fetched successfully.',
            'token_type' => 'Bearer',
            'data' => [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'payment_status' => $order->payment_status,
                'order_status' => $order->order_status,
                'grand_total' => $order->grand_total,
                'paid_at' => $order->paid_at?->toIso8601String(),
                'redirect_url' => $order->latestPaymentTransaction?->redirect_url,
            ],
        ]);
    }

    /**
     * Idempotently mark an order as paid, clear cart, and dispatch OrderPaid event.
     *
     * @param array<string, mixed> $gatewayResponse
     */
    protected function markOrderAsPaid(Order $order, array $gatewayResponse): Order
    {
        $wasNewlyPaid = false;

        $updatedOrder = DB::transaction(function () use ($order, $gatewayResponse, &$wasNewlyPaid): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->payment_status === 'paid') {
                return $lockedOrder;
            }

            $now = now();
            $lockedOrder->update([
                'payment_status' => 'paid',
                'order_status' => 'confirmed',
                'paid_at' => $now,
            ]);

            $transaction = $lockedOrder->latestPaymentTransaction()->first();
            if ($transaction) {
                $transaction->update([
                    'status' => 'success',
                    'raw_response' => $gatewayResponse,
                    'paid_at' => $now,
                ]);
            }

            CartItem::where('user_id', $lockedOrder->user_id)->delete();
            $wasNewlyPaid = true;

            return $lockedOrder;
        });

        if ($wasNewlyPaid) {
            OrderPaid::dispatch($updatedOrder);
        }

        return $updatedOrder;
    }

    /**
     * Mark a pending order and its latest transaction as failed.
     *
     * @param array<string, mixed> $gatewayResponse
     */
    protected function markOrderAsFailed(Order $order, array $gatewayResponse): void
    {
        DB::transaction(function () use ($order, $gatewayResponse): void {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->payment_status === 'paid') {
                return;
            }

            $lockedOrder->update([
                'payment_status' => 'failed',
            ]);

            $transaction = $lockedOrder->latestPaymentTransaction()->first();
            if ($transaction) {
                $transaction->update([
                    'status' => 'failed',
                    'raw_response' => $gatewayResponse,
                ]);
            }
        });
    }
}
