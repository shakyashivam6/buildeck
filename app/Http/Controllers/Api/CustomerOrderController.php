<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerOrderController extends Controller
{
    /**
     * Standard JSON error response helper.
     */
    protected function errorResponse(string $message, int $statusCode = 422, mixed $data = []): JsonResponse
    {
        return response()->json([
            'auth_status' => true,
            'res' => 'error',
            'msg' => $message,
            'token_type' => 'Bearer',
            'data' => $data,
        ], $statusCode);
    }

    /**
     * Standard JSON success response helper.
     */
    protected function successResponse(string $message, mixed $data = [], int $statusCode = 200): JsonResponse
    {
        return response()->json([
            'auth_status' => true,
            'res' => 'success',
            'msg' => $message,
            'token_type' => 'Bearer',
            'data' => $data,
        ], $statusCode);
    }

    /**
     * List the authenticated customer's previous orders with filters and pagination.
     *
     * GET /api/customer/orders
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $query = Order::query()
            ->where('user_id', $userId)
            ->with([
                'items.product:id,name,sku,cover_image',
                'items.uom:id,name,symbol',
                'items.vendor:id,vendor_name,mobile',
                'latestPaymentTransaction',
            ]);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search): void {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('delivery_address', 'like', "%{$search}%")
                    ->orWhere('delivery_mobile', 'like', "%{$search}%")
                    ->orWhereHas('items.product', function ($productQuery) use ($search): void {
                        $productQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    })
                    ->orWhereHas('items.vendor', function ($vendorQuery) use ($search): void {
                        $vendorQuery->where('vendor_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('order_status')) {
            $query->where('order_status', $request->string('order_status')->toString());
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->string('payment_status')->toString());
        }

        if ($request->filled('vendor_status')) {
            $vendorStatus = $request->string('vendor_status')->toString();
            $query->whereHas('items', function ($q) use ($vendorStatus): void {
                $q->where('vendor_status', $vendorStatus);
            });
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->string('from_date')->toString());
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->string('to_date')->toString());
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $orders = $query->latest()->paginate($perPage);

        $summaryBase = Order::query()->where('user_id', $userId);
        $summary = [
            'total_orders' => (clone $summaryBase)->count(),
            'paid_orders' => (clone $summaryBase)->where('payment_status', 'paid')->count(),
            'pending_payment' => (clone $summaryBase)->where('payment_status', 'pending')->count(),
            'confirmed' => (clone $summaryBase)->where('order_status', 'confirmed')->count(),
            'cancelled' => (clone $summaryBase)->where('order_status', 'cancelled')->count(),
        ];

        return $this->successResponse('Customer orders fetched successfully.', [
            'summary' => $summary,
            'orders' => $orders->getCollection()->map(fn (Order $order): array => $this->formatOrder($order))->values(),
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    /**
     * Get detailed view of a specific customer order by order_number or id.
     *
     * GET /api/customer/orders/{orderNumber}
     */
    public function show(Request $request, string $orderNumber): JsonResponse
    {
        $userId = $request->user()->id;

        $order = Order::query()
            ->where('user_id', $userId)
            ->where(function ($q) use ($orderNumber): void {
                $q->where('order_number', $orderNumber);
                if (ctype_digit($orderNumber)) {
                    $q->orWhere('id', (int) $orderNumber);
                }
            })
            ->with([
                'items.product:id,name,sku,cover_image',
                'items.uom:id,name,symbol',
                'items.vendor:id,vendor_name,mobile,address',
                'latestPaymentTransaction',
            ])
            ->first();

        if (! $order) {
            return $this->errorResponse('Order not found.', 404);
        }

        return $this->successResponse('Order details fetched successfully.', $this->formatOrder($order, true));
    }

    /**
     * Format an order for customer history list and detail responses.
     *
     * @return array<string, mixed>
     */
    protected function formatOrder(Order $order, bool $includeVendorGroups = false): array
    {
        $items = $order->items->map(function (OrderItem $item): array {
            return [
                'id' => $item->id,
                'vendor_id' => $item->vendor_id,
                'vendor_name' => $item->vendor?->vendor_name,
                'product_id' => $item->product_id,
                'product_name' => $item->product?->name,
                'product_sku' => $item->product?->sku,
                'cover_image_url' => $item->product?->cover_image_url,
                'uom_id' => $item->uom_id,
                'uom_name' => $item->uom?->name,
                'uom_symbol' => $item->uom?->symbol,
                'variant_label' => $item->variant_label,
                'purchase_type' => $item->purchase_type,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'total_price' => $item->total_price,
                'vendor_delivery_charge' => $item->vendor_delivery_charge,
                'vendor_status' => $item->vendor_status,
                'vendor_reviewed_at' => $item->vendor_reviewed_at?->toIso8601String(),
                'vendor_rejection_reason' => $item->vendor_rejection_reason,
            ];
        })->values();

        $transaction = $order->latestPaymentTransaction;

        $formatted = [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'payment_status' => $order->payment_status,
            'order_status' => $order->order_status,
            'items_count' => $items->count(),
            'payment_details' => [
                'items_subtotal' => $order->items_subtotal,
                'delivery_charge_total' => $order->delivery_charge_total,
                'platform_fee' => $order->platform_fee,
                'is_platform_fee_waived' => $order->is_platform_fee_waived,
                'payable_platform_fee' => $order->payable_platform_fee,
                'grand_total' => $order->grand_total,
            ],
            'delivery_details' => [
                'address' => $order->delivery_address,
                'lat' => $order->delivery_lat,
                'long' => $order->delivery_long,
                'mobile' => $order->delivery_mobile,
                'alternate_mobile' => $order->delivery_alternate_mobile,
            ],
            'latest_payment' => $transaction ? [
                'gateway' => $transaction->gateway,
                'cf_order_id' => $transaction->cf_order_id,
                'status' => $transaction->status,
                'redirect_url' => $transaction->redirect_url,
                'paid_at' => $transaction->paid_at?->toIso8601String(),
            ] : null,
            'items' => $items,
            'paid_at' => $order->paid_at?->toIso8601String(),
            'created_at' => $order->created_at?->toIso8601String(),
        ];

        if ($includeVendorGroups) {
            $formatted['vendors'] = $order->items->groupBy('vendor_id')->map(function ($vendorItems): array {
                $first = $vendorItems->first();
                $vendor = $first?->vendor;
                $subtotal = round((float) $vendorItems->sum('total_price'), 2);
                $deliveryCharge = round((float) ($first?->vendor_delivery_charge ?? 0), 2);

                return [
                    'vendor_id' => $first?->vendor_id,
                    'vendor_name' => $vendor?->vendor_name,
                    'vendor_mobile' => $vendor?->mobile,
                    'vendor_status' => $first?->vendor_status,
                    'vendor_rejection_reason' => $first?->vendor_rejection_reason,
                    'vendor_subtotal' => $subtotal,
                    'vendor_delivery_charge' => $deliveryCharge,
                    'vendor_total' => round($subtotal + $deliveryCharge, 2),
                    'items_count' => $vendorItems->count(),
                ];
            })->values();
        }

        return $formatted;
    }
}
