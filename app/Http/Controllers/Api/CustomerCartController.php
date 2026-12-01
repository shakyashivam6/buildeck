<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Customer\AddToCartRequest;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductUomPrice;
use App\Models\VendorProduct;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerCartController extends Controller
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
     * Get dynamic pricing and UOM packaging options for customer Add-To-Cart modal.
     *
     * GET /api/customer/products/{productId}/pricing-modal?vendor_id={vendorId}
     */
    public function pricingModal(Request $request, int $productId): JsonResponse
    {
        $vendorId = $request->integer('vendor_id');
        if (! $vendorId) {
            return $this->errorResponse('vendor_id is required to fetch pricing options.', 422);
        }

        $vendorProduct = VendorProduct::with(['vendor', 'product.baseUom', 'product.brand', 'product.uomPrices.uom', 'uomPrices.uom'])
            ->where('vendor_id', $vendorId)
            ->where('product_id', $productId)
            ->where('is_available', true)
            ->first();

        if (! $vendorProduct) {
            return $this->errorResponse('This product is currently not available from the selected vendor.', 404);
        }

        $product = $vendorProduct->product;
        $vendorBasePrice = (float) $vendorProduct->amount;

        $options = [];
        $activeVendorUoms = $vendorProduct->uomPrices->where('is_active', true);
        $uomTiers = $activeVendorUoms->isNotEmpty() ? $activeVendorUoms : $product->uomPrices;

        // Traverse configured UOM variants (Vendor-specific if available, fallback to Master)
        foreach ($uomTiers as $uomPrice) {
            $conversionFactor = (float) $uomPrice->conversion_factor;
            // Unit selling price: vendor direct price or derived from base price
            $sellingPrice = isset($uomPrice->selling_price)
                ? (float) $uomPrice->selling_price
                : round($vendorBasePrice * $conversionFactor, 2);

            $mrp = $uomPrice->mrp ? round((float) $uomPrice->mrp, 2) : null;
            $variantName = $uomPrice->variant_label ?: ($uomPrice->uom?->name ?? 'Pack');
            $isVendorUom = $uomPrice instanceof \App\Models\VendorProductUom;

            // 1. Complete Package / Variant Option (e.g. 1 Kg Pack, 2 Kg Pack, Length, etc.)
            $options[] = [
                'type' => 'package',
                'vendor_product_uom_id' => $isVendorUom ? $uomPrice->id : null,
                'product_uom_price_id' => $isVendorUom ? $uomPrice->product_uom_price_id : $uomPrice->id,
                'variant_label' => $uomPrice->variant_label,
                'label' => $uomPrice->variant_label
                    ?: ($uomPrice->pack_contain_qty
                        ? "{$uomPrice->uom?->name} ({$uomPrice->pack_contain_qty} {$uomPrice->uom?->symbol})"
                        : ($uomPrice->uom?->name ?? 'Standard Pack')),
                'uom_id' => $uomPrice->uom_id,
                'uom_name' => $uomPrice->uom?->name,
                'unit_symbol' => $uomPrice->uom?->symbol,
                'conversion_factor' => $conversionFactor,
                'selling_price' => $sellingPrice,
                'mrp' => $mrp,
                'min_qty' => (float) ($uomPrice->min_order_qty ?: 1.00),
                'step_qty' => (float) ($uomPrice->step_qty ?: 1.00),
                'is_default' => (bool) $uomPrice->is_default_selling_unit,
                'max_available_qty' => null,
            ];

            // 2. Loose Sale Option (If allowed for this vendor & variant)
            if ($uomPrice->allow_loose_sale) {
                $looseRate = $conversionFactor > 0 ? round($sellingPrice / $conversionFactor, 2) : $sellingPrice;
                $looseUomId = $product->base_uom_id ?: $uomPrice->uom_id;
                $looseUomName = $product->baseUom?->name ?: $uomPrice->uom?->name;
                $looseSymbol = $product->baseUom?->symbol ?: $uomPrice->uom?->symbol;

                $options[] = [
                    'type' => 'loose',
                    'vendor_product_uom_id' => $isVendorUom ? $uomPrice->id : null,
                    'product_uom_price_id' => $isVendorUom ? $uomPrice->product_uom_price_id : $uomPrice->id,
                    'variant_label' => $uomPrice->variant_label ? "{$uomPrice->variant_label} (Loose)" : 'Loose Sale',
                    'label' => "Loose / Retail Sale ({$variantName})",
                    'uom_id' => $looseUomId,
                    'uom_name' => $looseUomName,
                    'unit_symbol' => $looseSymbol,
                    'conversion_factor' => 1.0000,
                    'selling_price' => $looseRate,
                    'mrp' => null,
                    'min_qty' => (float) ($uomPrice->min_order_qty ?: 1.00),
                    'step_qty' => (float) ($uomPrice->step_qty ?: 1.00),
                    'is_default' => false,
                    'max_available_qty' => null,
                ];
            }
        }

        return $this->successResponse('Product packaging & pricing options loaded.', [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'brand' => $product->brand?->name,
            'cover_image_url' => $product->cover_image_url,
            'vendor' => [
                'id' => $vendorProduct->vendor_id,
                'vendor_name' => $vendorProduct->vendor?->vendor_name,
                'is_available' => (bool) $vendorProduct->is_available,
            ],
            'options' => $options,
        ]);
    }

    /**
     * Add an item to customer's cart with selected UOM & packaging type.
     *
     * POST /api/customer/cart/add
     */
    public function addToCart(AddToCartRequest $request): JsonResponse
    {
        $user = $request->user();
        $vendorId = $request->integer('vendor_id');
        $productId = $request->integer('product_id');
        $vendorProductUomId = $request->integer('vendor_product_uom_id') ?: null;
        $productUomPriceId = $request->integer('product_uom_price_id') ?: null;
        $uomId = $request->integer('uom_id') ?: null;
        $purchaseType = $request->string('purchase_type');
        $quantity = (float) $request->input('quantity');

        // Check Vendor Product Availability (no quantity stock check)
        $vendorProduct = VendorProduct::with('uomPrices')
            ->where('vendor_id', $vendorId)
            ->where('product_id', $productId)
            ->where('is_available', true)
            ->first();

        if (! $vendorProduct) {
            return $this->errorResponse('This product is currently not available from the selected vendor.', 404);
        }

        $vendorUom = $vendorProductUomId
            ? $vendorProduct->uomPrices->where('is_active', true)->firstWhere('id', $vendorProductUomId)
            : $vendorProduct->uomPrices->where('is_active', true)->firstWhere('uom_id', $uomId);

        $masterUom = $productUomPriceId
            ? ProductUomPrice::where('product_id', $productId)->find($productUomPriceId)
            : ProductUomPrice::where('product_id', $productId)
                ->when($uomId, fn ($q) => $q->where('uom_id', $uomId))
                ->first();

        $resolvedUomId = $uomId ?: ($vendorUom?->uom_id ?? $masterUom?->uom_id);
        $variantLabel = $vendorUom?->variant_label ?? $masterUom?->variant_label;

        // Validate loose sale permission
        if ($purchaseType === 'loose') {
            $isLooseAllowed = $vendorUom
                ? (bool) $vendorUom->allow_loose_sale
                : ($masterUom ? (bool) $masterUom->allow_loose_sale : false);

            if (! $isLooseAllowed) {
                return $this->errorResponse('This vendor does not allow loose sale for this item. Please select full package.', 422);
            }
        }

        // Determine conversion factor and unit price
        $conversionFactor = 1.0000;
        if ($purchaseType !== 'loose') {
            $conversionFactor = $vendorUom
                ? (float) $vendorUom->conversion_factor
                : ($masterUom ? (float) $masterUom->conversion_factor : 1.0000);
        }

        $baseQuantityNeeded = round($quantity * $conversionFactor, 2);

        // Calculate unit price and total
        if ($vendorUom && $purchaseType !== 'loose') {
            $unitPrice = (float) $vendorUom->selling_price;
        } elseif ($vendorUom && $purchaseType === 'loose') {
            $unitPrice = (float) $vendorUom->conversion_factor > 0
                ? round((float) $vendorUom->selling_price / (float) $vendorUom->conversion_factor, 2)
                : (float) $vendorUom->selling_price;
        } else {
            $unitPrice = round((float) $vendorProduct->amount * $conversionFactor, 2);
        }

        $totalPrice = round($unitPrice * $quantity, 2);

        // Store or update in cart_items (differentiating by selected variant)
        $cartItem = CartItem::updateOrCreate(
            [
                'user_id' => $user->id,
                'vendor_id' => $vendorId,
                'product_id' => $productId,
                'vendor_product_uom_id' => $vendorUom?->id,
                'uom_id' => $resolvedUomId,
                'purchase_type' => $purchaseType,
            ],
            [
                'product_uom_price_id' => $vendorUom?->product_uom_price_id ?? $masterUom?->id,
                'variant_label' => $variantLabel,
                'quantity' => $quantity,
                'conversion_factor' => $conversionFactor,
                'base_quantity' => $baseQuantityNeeded,
                'unit_price' => $unitPrice,
                'total_price' => $totalPrice,
            ]
        );

        $cartItem->load(['product', 'vendor', 'uom']);
        $multiVendorWarning = $this->buildMultiVendorWarning($user->id, $vendorId);

        return $this->successResponse('Item successfully added to cart.', [
            'cart_item_id' => $cartItem->id,
            'product_name' => $cartItem->product?->name,
            'vendor_name' => $cartItem->vendor?->vendor_name,
            'vendor_product_uom_id' => $cartItem->vendor_product_uom_id,
            'variant_label' => $cartItem->variant_label,
            'uom' => $cartItem->uom?->name,
            'purchase_type' => $cartItem->purchase_type,
            'quantity' => (float) $cartItem->quantity,
            'unit_price' => (float) $cartItem->unit_price,
            'total_price' => (float) $cartItem->total_price,
            'multi_vendor_warning' => $multiVendorWarning,
        ], 201);
    }

    /**
     * Get logged-in customer's cart.
     *
     * GET /api/customer/cart
     */
    public function getCart(Request $request): JsonResponse
    {
        $user = $request->user();

        $cartItems = CartItem::with(['product.baseUom', 'vendor', 'uom'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $totalCartAmount = $cartItems->sum('total_price');

        $items = $cartItems->map(function (CartItem $item) {
            return [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product?->name,
                'cover_image_url' => $item->product?->cover_image_url,
                'vendor_id' => $item->vendor_id,
                'vendor_name' => $item->vendor?->vendor_name,
                'vendor_product_uom_id' => $item->vendor_product_uom_id,
                'product_uom_price_id' => $item->product_uom_price_id,
                'variant_label' => $item->variant_label,
                'uom_id' => $item->uom_id,
                'uom_name' => $item->uom?->name,
                'purchase_type' => $item->purchase_type,
                'quantity' => (float) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'total_price' => (float) $item->total_price,
            ];
        });

        $multiVendorWarning = $this->buildMultiVendorWarning($user->id);

        return $this->successResponse('Cart items fetched successfully.', [
            'items' => $items,
            'total_items_count' => $cartItems->count(),
            'total_cart_amount' => round((float) $totalCartAmount, 2),
            'multi_vendor_warning' => $multiVendorWarning,
        ]);
    }

    /**
     * Remove an item from cart.
     *
     * DELETE /api/customer/cart/{id}
     */
    public function removeFromCart(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        $cartItem = CartItem::where('user_id', $user->id)->find($id);
        if (! $cartItem) {
            return $this->errorResponse('Cart item not found.', 404);
        }

        $cartItem->delete();

        return $this->successResponse('Item removed from cart.');
    }

    /**
     * Build a multi-vendor delivery charge warning if the cart contains items from more than one vendor.
     *
     * @return array<string, mixed>|null
     */
    protected function buildMultiVendorWarning(int $userId, ?int $currentVendorId = null): ?array
    {
        $cartItems = CartItem::with('vendor:id,vendor_name')
            ->where('user_id', $userId)
            ->orderBy('created_at')
            ->get();

        $distinctVendorIds = $cartItems->pluck('vendor_id')->unique()->values();
        if ($distinctVendorIds->count() <= 1) {
            return null;
        }

        $previousItem = $currentVendorId
            ? $cartItems->first(fn (CartItem $item) => (int) $item->vendor_id !== $currentVendorId)
            : $cartItems->first();

        $previousVendor = $previousItem?->vendor;
        $vendorCount = $distinctVendorIds->count();

        return [
            'has_multiple_vendors' => true,
            'vendor_count' => $vendorCount,
            'message' => "Your cart has products from {$vendorCount} different vendors, which will cost {$vendorCount} separate delivery charges. You can order from {$previousVendor?->vendor_name}'s shop to save on extra delivery charges.",
            'previous_vendor' => $previousVendor ? [
                'vendor_id' => $previousVendor->id,
                'vendor_name' => $previousVendor->vendor_name,
                'shop_api_url' => "/api/customer/vendors/{$previousVendor->id}/shop",
                'app_route' => "/vendor-shop/{$previousVendor->id}",
            ] : null,
        ];
    }
}
