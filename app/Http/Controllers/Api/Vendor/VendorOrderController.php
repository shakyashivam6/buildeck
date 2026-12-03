<?php

namespace App\Http\Controllers\Api\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\VendorProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VendorOrderController extends Controller
{
    /**
     * Get the authenticated user's approved vendor profile.
     */
    protected function getVendorProfile(Request $request): ?VendorProfile
    {
        $user = $request->user();
        if (! $user) {
            return null;
        }

        $vendorProfile = $user->vendorProfile;
        if (! $vendorProfile || $vendorProfile->status !== 'approved') {
            return null;
        }

        return $vendorProfile;
    }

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
     * List orders assigned to the authenticated vendor with filters.
     *
     * GET /api/vendor/orders
     */
    public function index(Request $request): JsonResponse
    {
        $vendor = $this->getVendorProfile($request);
        if (! $vendor) {
            return $this->errorResponse('Approved vendor profile not found.', 403);
        }

        $vendorId = $vendor->id;

        $query = Order::query()
            ->whereHas('items', function ($q) use ($vendorId): void {
                $q->where('vendor_id', $vendorId);
            })
            ->with([
                'user:id,name,email,mobile',
                'items' => function ($q) use ($vendorId): void {
                    $q->where('vendor_id', $vendorId)
                        ->with(['product:id,name,sku,cover_image', 'uom:id,name,symbol']);
                },
            ]);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search, $vendorId): void {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('delivery_mobile', 'like', "%{$search}%")
                    ->orWhere('delivery_address', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('mobile', 'like', "%{$search}%");
                    })
                    ->orWhereHas('items', function ($itemQuery) use ($search, $vendorId): void {
                        $itemQuery->where('vendor_id', $vendorId)
                            ->whereHas('product', function ($productQuery) use ($search): void {
                                $productQuery->where('name', 'like', "%{$search}%")
                                    ->orWhere('sku', 'like', "%{$search}%");
                            });
                    });
            });
        }

        if ($request->filled('vendor_status')) {
            $vendorStatus = $request->string('vendor_status')->toString();
            $query->whereHas('items', function ($q) use ($vendorId, $vendorStatus): void {
                $q->where('vendor_id', $vendorId)
                    ->where('vendor_status', $vendorStatus);
            });
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->string('payment_status')->toString());
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->string('from_date')->toString());
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->string('to_date')->toString());
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $orders = $query->latest()->paginate($perPage);

        $transformedOrders = $orders->getCollection()->map(function (Order $order): array {
            return $this->formatVendorOrder($order);
        })->values();

        $summaryBase = Order::query()->whereHas('items', function ($q) use ($vendorId): void {
            $q->where('vendor_id', $vendorId);
        });

        $summary = [
            'total_orders' => (clone $summaryBase)->count(),
            'pending_review' => (clone $summaryBase)->whereHas('items', fn ($q) => $q->where('vendor_id', $vendorId)->where('vendor_status', 'pending_review'))->count(),
            'accepted' => (clone $summaryBase)->whereHas('items', fn ($q) => $q->where('vendor_id', $vendorId)->where('vendor_status', 'accepted'))->count(),
            'rejected' => (clone $summaryBase)->whereHas('items', fn ($q) => $q->where('vendor_id', $vendorId)->where('vendor_status', 'rejected'))->count(),
        ];

        return $this->successResponse('Vendor orders fetched successfully.', [
            'summary' => $summary,
            'orders' => $transformedOrders,
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    /**
     * Review a specific order assigned to the authenticated vendor.
     *
     * GET /api/vendor/orders/{orderId}
     */
    public function show(Request $request, int $orderId): JsonResponse
    {
        $vendor = $this->getVendorProfile($request);
        if (! $vendor) {
            return $this->errorResponse('Approved vendor profile not found.', 403);
        }

        $order = $this->findVendorOrder($orderId, $vendor->id);
        if (! $order) {
            return $this->errorResponse('Order not found for this vendor.', 404);
        }

        return $this->successResponse('Order details fetched successfully.', $this->formatVendorOrder($order));
    }

    /**
     * Accept an order after vendor review.
     *
     * POST /api/vendor/orders/{orderId}/accept
     */
    public function accept(Request $request, int $orderId): JsonResponse
    {
        $vendor = $this->getVendorProfile($request);
        if (! $vendor) {
            return $this->errorResponse('Approved vendor profile not found.', 403);
        }

        $order = $this->findVendorOrder($orderId, $vendor->id);
        if (! $order) {
            return $this->errorResponse('Order not found for this vendor.', 404);
        }

        if ($order->order_status === 'cancelled') {
            return $this->errorResponse('Cancelled orders cannot be accepted.', 422);
        }

        if ($order->payment_status !== 'paid') {
            return $this->errorResponse('Only paid orders can be accepted.', 422);
        }

        $currentStatus = $order->items->first()?->vendor_status ?? 'pending_review';
        if ($currentStatus === 'accepted') {
            return $this->errorResponse('Order has already been accepted.', 422);
        }

        if ($currentStatus === 'rejected') {
            return $this->errorResponse('Rejected orders cannot be accepted.', 422);
        }

        DB::transaction(function () use ($order, $vendor): void {
            OrderItem::where('order_id', $order->id)
                ->where('vendor_id', $vendor->id)
                ->update([
                    'vendor_status' => 'accepted',
                    'vendor_reviewed_at' => now(),
                    'vendor_rejection_reason' => null,
                ]);
        });

        $updatedOrder = $this->findVendorOrder($order->id, $vendor->id);

        return $this->successResponse(
            'Order accepted successfully.',
            $this->formatVendorOrder($updatedOrder)
        );
    }

    /**
     * Reject an order after vendor review.
     *
     * POST /api/vendor/orders/{orderId}/reject
     */
    public function reject(Request $request, int $orderId): JsonResponse
    {
        $vendor = $this->getVendorProfile($request);
        if (! $vendor) {
            return $this->errorResponse('Approved vendor profile not found.', 403);
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $order = $this->findVendorOrder($orderId, $vendor->id);
        if (! $order) {
            return $this->errorResponse('Order not found for this vendor.', 404);
        }

        $currentStatus = $order->items->first()?->vendor_status ?? 'pending_review';
        if ($currentStatus === 'accepted') {
            return $this->errorResponse('Accepted orders cannot be rejected.', 422);
        }

        if ($currentStatus === 'rejected') {
            return $this->errorResponse('Order has already been rejected.', 422);
        }

        DB::transaction(function () use ($order, $vendor, $validated): void {
            OrderItem::where('order_id', $order->id)
                ->where('vendor_id', $vendor->id)
                ->update([
                    'vendor_status' => 'rejected',
                    'vendor_reviewed_at' => now(),
                    'vendor_rejection_reason' => $validated['reason'] ?? null,
                ]);
        });

        $updatedOrder = $this->findVendorOrder($order->id, $vendor->id);

        return $this->successResponse(
            'Order rejected successfully.',
            $this->formatVendorOrder($updatedOrder)
        );
    }

    /**
     * Find an order that includes items belonging to the given vendor.
     */
    protected function findVendorOrder(int $orderId, int $vendorId): ?Order
    {
        return Order::query()
            ->where('id', $orderId)
            ->whereHas('items', function ($q) use ($vendorId): void {
                $q->where('vendor_id', $vendorId);
            })
            ->with([
                'user:id,name,email,mobile',
                'items' => function ($q) use ($vendorId): void {
                    $q->where('vendor_id', $vendorId)
                        ->with(['product:id,name,sku,cover_image', 'uom:id,name,symbol']);
                },
            ])
            ->first();
    }

    /**
     * Format order details, customer location, and WhatsApp share payload for a vendor.
     *
     * @return array<string, mixed>
     */
    protected function formatVendorOrder(Order $order): array
    {
        $firstItem = $order->items->first();
        $vendorSubtotal = round((float) $order->items->sum('total_price'), 2);
        $vendorDeliveryCharge = round((float) ($firstItem?->vendor_delivery_charge ?? 0), 2);
        $vendorTotal = round($vendorSubtotal + $vendorDeliveryCharge, 2);

        $customerName = $order->user?->name ?? 'Customer';
        $customerMobile = $order->delivery_mobile ?: ($order->user?->mobile ?? '');
        $googleMapsUrl = ($order->delivery_lat !== null && $order->delivery_long !== null)
            ? "https://www.google.com/maps?q={$order->delivery_lat},{$order->delivery_long}"
            : null;

        $whatsappMessageLines = array_filter([
            "Order: {$order->order_number}",
            "Customer: {$customerName}",
            $customerMobile ? "Mobile: {$customerMobile}" : null,
            $order->delivery_alternate_mobile ? "Alt Mobile: {$order->delivery_alternate_mobile}" : null,
            $order->delivery_address ? "Address: {$order->delivery_address}" : null,
            $googleMapsUrl ? "Location: {$googleMapsUrl}" : null,
            'Amount: ₹' . number_format($vendorTotal, 2),
        ]);
        $whatsappMessage = implode("\n", $whatsappMessageLines);
        $whatsappShareUrl = 'https://wa.me/?text=' . rawurlencode($whatsappMessage);

        $digits = preg_replace('/\D+/', '', $customerMobile);
        $customerWhatsappUrl = $digits !== ''
            ? "https://wa.me/{$digits}?text=" . rawurlencode($whatsappMessage)
            : null;

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'order_status' => $order->order_status,
            'payment_status' => $order->payment_status,
            'paid_at' => $order->paid_at?->toIso8601String(),
            'created_at' => $order->created_at?->toIso8601String(),
            'vendor_status' => $firstItem?->vendor_status ?? 'pending_review',
            'vendor_reviewed_at' => $firstItem?->vendor_reviewed_at?->toIso8601String(),
            'vendor_rejection_reason' => $firstItem?->vendor_rejection_reason,
            'vendor_subtotal' => $vendorSubtotal,
            'vendor_delivery_charge' => $vendorDeliveryCharge,
            'vendor_total' => $vendorTotal,
            'customer' => [
                'id' => $order->user?->id,
                'name' => $customerName,
                'mobile' => $customerMobile,
                'alternate_mobile' => $order->delivery_alternate_mobile,
                'email' => $order->user?->email,
            ],
            'delivery_location' => [
                'address' => $order->delivery_address,
                'lat' => $order->delivery_lat,
                'long' => $order->delivery_long,
                'google_maps_url' => $googleMapsUrl,
            ],
            'whatsapp_share' => [
                'message' => $whatsappMessage,
                'share_url' => $whatsappShareUrl,
                'customer_chat_url' => $customerWhatsappUrl,
                'google_maps_url' => $googleMapsUrl,
            ],
            'items_count' => $order->items->count(),
            'items' => $order->items->map(function (OrderItem $item): array {
                return [
                    'id' => $item->id,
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
                ];
            })->values()->all(),
        ];
    }
}
