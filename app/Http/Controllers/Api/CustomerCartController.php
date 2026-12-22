<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Customer\AddToCartRequest;
use App\Models\CartItem;
use App\Models\CheckoutRule;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ProductUomPrice;
use App\Models\User;
use App\Models\VendorProduct;
use App\Services\CashfreeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CustomerCartController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected CashfreeService $cashfreeService,
    ) {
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

        $vendorProduct = VendorProduct::with(['vendor', 'product.baseUom', 'product.brand', 'product.uomPrices.uom', 'uomPrices.uom', 'uomPrices.productUomPrice.product'])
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

        $schema = is_array($product->variant_attributes_schema)
            ? array_values(array_filter($product->variant_attributes_schema))
            : [];
        $structuredVariants = [];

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
            $masterUom = $isVendorUom ? $uomPrice->productUomPrice : $uomPrice;
            $variantAttrs = $masterUom?->variant_attributes;
            $variantImageUrl = $masterUom?->variant_image_url ?? $product->cover_image_url;
            $discountPercent = ($mrp && $mrp > $sellingPrice)
                ? (int) round((($mrp - $sellingPrice) / $mrp) * 100)
                : 0;
            $bulkPrice = $uomPrice->bulk_discount_price
                ? (float) $uomPrice->bulk_discount_price
                : ($masterUom?->bulk_discount_price ? (float) $masterUom->bulk_discount_price : null);
            $bulkMinQty = $uomPrice->bulk_min_qty
                ? (float) $uomPrice->bulk_min_qty
                : ($masterUom?->bulk_min_qty ? (float) $masterUom->bulk_min_qty : null);
            $variantStock = ($isVendorUom && $uomPrice->stock !== null) ? (float) $uomPrice->stock : null;
            $lastAttrName = ! empty($schema) ? $schema[count($schema) - 1] : null;
            $optionValue = ($lastAttrName && is_array($variantAttrs) && isset($variantAttrs[$lastAttrName]))
                ? (string) $variantAttrs[$lastAttrName]
                : ($uomPrice->variant_label ?: ($uomPrice->uom?->name ?? 'Standard'));

            $structuredVariants[] = [
                'vendor_product_uom_id' => $isVendorUom ? $uomPrice->id : null,
                'product_uom_price_id' => $isVendorUom ? $uomPrice->product_uom_price_id : $uomPrice->id,
                'variant_label' => $uomPrice->variant_label,
                'variant_attributes' => $variantAttrs,
                'option_value' => $optionValue,
                'variant_image_url' => $variantImageUrl,
                'uom_id' => $uomPrice->uom_id,
                'uom_name' => $uomPrice->uom?->name,
                'unit_symbol' => $uomPrice->uom?->symbol,
                'selling_price' => $sellingPrice,
                'mrp' => $mrp,
                'discount_percent' => $discountPercent,
                'bulk_discount_price' => $bulkPrice,
                'bulk_min_qty' => $bulkMinQty,
                'min_qty' => (float) ($uomPrice->min_order_qty ?: 1.00),
                'step_qty' => (float) ($uomPrice->step_qty ?: 1.00),
                'stock' => $variantStock,
                'is_default' => (bool) $uomPrice->is_default_selling_unit,
                'is_available' => $variantStock === null || $variantStock > 0,
            ];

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

        $filterAttributes = [];
        $optionAttribute = null;
        if (! empty($schema)) {
            $optionAttribute = $schema[count($schema) - 1];
            $filterNames = array_slice($schema, 0, -1);
            foreach ($filterNames as $attrName) {
                $values = collect($structuredVariants)
                    ->map(fn ($v) => $v['variant_attributes'][$attrName] ?? null)
                    ->filter(fn ($val) => $val !== null && $val !== '')
                    ->unique()
                    ->values()
                    ->all();
                if (! empty($values)) {
                    $filterAttributes[] = [
                        'name' => $attrName,
                        'values' => $values,
                    ];
                }
            }
        }

        return $this->successResponse('Product packaging & pricing options loaded.', [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'brand' => $product->brand?->name,
            'cover_image_url' => $product->cover_image_url,
            'tax_label' => $product->tax_label ?: 'Incl GST',
            'vendor' => [
                'id' => $vendorProduct->vendor_id,
                'vendor_name' => $vendorProduct->vendor?->vendor_name,
                'delivery_eta_text' => $vendorProduct->vendor?->delivery_eta_text ?: '60 Mins',
                'is_available' => (bool) $vendorProduct->is_available,
            ],
            'variant_selector' => [
                'has_variants' => ! empty($schema) || count($structuredVariants) > 1,
                'filter_attributes' => $filterAttributes,
                'option_attribute' => $optionAttribute,
                'variants' => $structuredVariants,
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

        if ($vendorUom && $vendorUom->stock !== null && (float) $vendorUom->stock < $quantity) {
            return $this->errorResponse("Only {$vendorUom->stock} units available for this variant.", 422);
        }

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
        $items = $this->formatCartItems($cartItems);

        $multiVendorWarning = $this->buildMultiVendorWarning($user->id);
        $deliveryBreakdown = $this->buildVendorDeliveryBreakdown($cartItems);
        $paymentDetails = CheckoutRule::current()->calculatePaymentDetails(
            (float) $totalCartAmount,
            $deliveryBreakdown['delivery_charge_total']
        );
        $paymentDetails['vendor_delivery_charges'] = $deliveryBreakdown['vendor_delivery_charges'];
        $deliveryDetails = $this->buildDeliveryDetails($user);

        return $this->successResponse('Cart items fetched successfully.', [
            'items' => $items,
            'total_items_count' => $cartItems->count(),
            'total_cart_amount' => round((float) $totalCartAmount, 2),
            'payment_details' => $paymentDetails,
            'delivery_details' => $deliveryDetails,
            'multi_vendor_warning' => $multiVendorWarning,
        ]);
    }

    /**
     * Get checkout payment details and delivery location readiness.
     *
     * GET /api/customer/checkout/summary
     */
    public function checkoutSummary(Request $request): JsonResponse
    {
        $user = $request->user();

        $cartItems = CartItem::with(['product.baseUom', 'vendor', 'uom'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $itemsSubtotal = (float) $cartItems->sum('total_price');
        $deliveryBreakdown = $this->buildVendorDeliveryBreakdown($cartItems);
        $paymentDetails = CheckoutRule::current()->calculatePaymentDetails(
            $itemsSubtotal,
            $deliveryBreakdown['delivery_charge_total']
        );
        $paymentDetails['vendor_delivery_charges'] = $deliveryBreakdown['vendor_delivery_charges'];
        $deliveryDetails = $this->buildDeliveryDetails($user);

        return $this->successResponse('Checkout summary fetched successfully.', [
            'items' => $this->formatCartItems($cartItems),
            'total_items_count' => $cartItems->count(),
            'payment_details' => $paymentDetails,
            'delivery_details' => $deliveryDetails,
            'multi_vendor_warning' => $this->buildMultiVendorWarning($user->id),
        ]);
    }

    /**
     * Validate delivery location/contact and return checkout payment details.
     *
     * POST /api/customer/checkout
     */
    public function checkout(Request $request): JsonResponse
    {
        $user = $request->user();

        $cartItems = CartItem::with(['product.baseUom', 'vendor', 'uom'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        if ($cartItems->isEmpty()) {
            return $this->errorResponse('Your cart is empty. Please add products before checkout.', 422);
        }

        $validator = Validator::make($request->all(), [
            'address' => ['nullable', 'string', 'max:500'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'long' => ['nullable', 'numeric', 'between:-180,180'],
            'mobile' => ['nullable', 'string', 'max:20', Rule::unique('users', 'mobile')->ignore($user->id)],
            'alternate_mobile' => ['nullable', 'string', 'max:20'],
        ]);

        if ($validator->fails()) {
            return $this->errorResponse($validator->errors()->first(), 422, $validator->errors());
        }

        $validated = $validator->validated();
        $selectedAddress = $this->resolveSelectedAddress($user);

        if ($selectedAddress) {
            $effectiveAddress = $this->formatCustomerAddress($selectedAddress);
            $effectiveLat = (float) $selectedAddress->lat;
            $effectiveLong = (float) $selectedAddress->long;
        } else {
            $effectiveAddress = $request->filled('address') ? trim((string) $validated['address']) : $user->address;
            $effectiveLat = $request->has('lat') && $validated['lat'] !== null ? (float) $validated['lat'] : ($user->lat !== null ? (float) $user->lat : null);
            $effectiveLong = $request->has('long') && $validated['long'] !== null ? (float) $validated['long'] : ($user->long !== null ? (float) $user->long : null);
        }

        $effectiveMobile = $request->filled('mobile') ? trim((string) $validated['mobile']) : $user->mobile;
        $effectiveAlternateMobile = $request->exists('alternate_mobile')
            ? ($validated['alternate_mobile'] !== null ? trim((string) $validated['alternate_mobile']) : null)
            : $user->alternate_mobile;

        $missingFields = [];
        if (! is_string($effectiveAddress) || trim($effectiveAddress) === '') {
            $missingFields[] = 'address';
        }
        if ($effectiveLat === null) {
            $missingFields[] = 'lat';
        }
        if ($effectiveLong === null) {
            $missingFields[] = 'long';
        }
        if (! is_string($effectiveMobile) || trim($effectiveMobile) === '') {
            $missingFields[] = 'mobile';
        }

        if ($missingFields !== []) {
            return $this->errorResponse(
                'Please set your delivery address, GPS location (lat/long), and mobile number before checkout.',
                422,
                [
                    'missing_fields' => $missingFields,
                    'delivery_details' => $this->buildDeliveryDetails(
                        $user,
                        $effectiveAddress,
                        $effectiveLat,
                        $effectiveLong,
                        $effectiveMobile,
                        $effectiveAlternateMobile
                    ),
                ]
            );
        }

        $user->update([
            'address' => $effectiveAddress,
            'lat' => $effectiveLat,
            'long' => $effectiveLong,
            'mobile' => $effectiveMobile,
            'alternate_mobile' => $effectiveAlternateMobile !== '' ? $effectiveAlternateMobile : null,
        ]);

        $itemsSubtotal = (float) $cartItems->sum('total_price');
        $deliveryBreakdown = $this->buildVendorDeliveryBreakdown($cartItems);
        $paymentDetails = CheckoutRule::current()->calculatePaymentDetails(
            $itemsSubtotal,
            $deliveryBreakdown['delivery_charge_total']
        );
        $paymentDetails['vendor_delivery_charges'] = $deliveryBreakdown['vendor_delivery_charges'];

        $vendorChargesById = collect($deliveryBreakdown['vendor_delivery_charges'])
            ->keyBy('vendor_id');

        [$order, $transaction] = DB::transaction(function () use (
            $user,
            $selectedAddress,
            $cartItems,
            $paymentDetails,
            $vendorChargesById,
            $effectiveAddress,
            $effectiveLat,
            $effectiveLong,
            $effectiveMobile,
            $effectiveAlternateMobile
        ): array {
            $order = Order::create([
                'order_number' => 'ORD-' . strtoupper(Str::random(10)),
                'user_id' => $user->id,
                'customer_address_id' => $selectedAddress?->id,
                'items_subtotal' => $paymentDetails['items_subtotal'],
                'delivery_charge_total' => $paymentDetails['delivery_charge_total'],
                'platform_fee' => $paymentDetails['platform_fee'],
                'is_platform_fee_waived' => $paymentDetails['is_platform_fee_waived'],
                'payable_platform_fee' => $paymentDetails['payable_platform_fee'],
                'grand_total' => $paymentDetails['grand_total'],
                'delivery_address' => $effectiveAddress,
                'delivery_lat' => $effectiveLat,
                'delivery_long' => $effectiveLong,
                'delivery_mobile' => $effectiveMobile,
                'delivery_alternate_mobile' => $effectiveAlternateMobile !== '' ? $effectiveAlternateMobile : null,
                'payment_status' => 'pending',
                'order_status' => 'pending_payment',
            ]);

            foreach ($cartItems as $item) {
                $vendorCharge = (float) ($vendorChargesById[$item->vendor_id]['basic_delivery_charge'] ?? 0);

                OrderItem::create([
                    'order_id' => $order->id,
                    'vendor_id' => $item->vendor_id,
                    'product_id' => $item->product_id,
                    'uom_id' => $item->uom_id,
                    'variant_label' => $item->variant_label,
                    'purchase_type' => $item->purchase_type,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'total_price' => $item->total_price,
                    'vendor_delivery_charge' => $vendorCharge,
                ]);
            }

            $transaction = PaymentTransaction::create([
                'order_id' => $order->id,
                'user_id' => $user->id,
                'gateway' => 'cashfree',
                'amount' => $order->grand_total,
                'currency' => 'INR',
                'status' => 'initiated',
            ]);

            return [$order, $transaction];
        });

        $returnUrl = url('/api/customer/payments/cashfree/callback') . '?order_id={order_id}';
        $notifyUrl = url('/api/webhooks/cashfree');

        $cashfreeResult = $this->cashfreeService->createOrder($order, $user, $returnUrl, $notifyUrl);

        $transaction->update([
            'cf_order_id' => $cashfreeResult['cf_order_id'],
            'payment_session_id' => $cashfreeResult['payment_session_id'],
            'redirect_url' => $cashfreeResult['redirect_url'],
            'raw_request' => $cashfreeResult['request_payload'],
            'raw_response' => $cashfreeResult['raw_response'],
            'status' => $cashfreeResult['success'] ? 'pending' : 'failed',
        ]);

        if (! $cashfreeResult['success']) {
            return $this->errorResponse(
                $cashfreeResult['error'] ?? 'Unable to initiate Cashfree payment.',
                502,
                [
                    'order_number' => $order->order_number,
                    'payment_status' => $order->payment_status,
                ]
            );
        }

        return $this->successResponse('Checkout initiated. Redirect to Cashfree to complete payment.', [
            'items' => $this->formatCartItems($cartItems),
            'total_items_count' => $cartItems->count(),
            'payment_details' => $paymentDetails,
            'delivery_details' => $this->buildDeliveryDetails($user->fresh()),
            'multi_vendor_warning' => $this->buildMultiVendorWarning($user->id),
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'customer_address_id' => $order->customer_address_id,
                'delivery_address' => $order->delivery_address,
                'delivery_lat' => $order->delivery_lat,
                'delivery_long' => $order->delivery_long,
                'payment_status' => $order->payment_status,
                'order_status' => $order->order_status,
                'grand_total' => $order->grand_total,
            ],
            'cashfree' => [
                'cf_order_id' => $cashfreeResult['cf_order_id'],
                'payment_session_id' => $cashfreeResult['payment_session_id'],
                'environment' => $this->cashfreeService->getEnvironment(),
                'redirect_url' => $cashfreeResult['redirect_url'],
            ],
        ]);
    }

    /**
     * Calculate per-vendor basic delivery charges for distinct vendors present in the cart.
     *
     * @param \Illuminate\Support\Collection<int, CartItem> $cartItems
     * @return array{
     *     delivery_charge_total: float,
     *     vendor_delivery_charges: list<array{vendor_id: int, vendor_name: ?string, basic_delivery_charge: float}>
     * }
     */
    protected function buildVendorDeliveryBreakdown($cartItems): array
    {
        $vendorBreakdown = [];
        $totalDeliveryCharge = 0.0;

        foreach ($cartItems->groupBy('vendor_id') as $vendorId => $items) {
            $vendor = $items->first()?->vendor;
            $charge = round((float) ($vendor?->basic_delivery_charge ?? 0), 2);
            $totalDeliveryCharge += $charge;

            $vendorBreakdown[] = [
                'vendor_id' => (int) $vendorId,
                'vendor_name' => $vendor?->vendor_name,
                'basic_delivery_charge' => $charge,
            ];
        }

        return [
            'delivery_charge_total' => round($totalDeliveryCharge, 2),
            'vendor_delivery_charges' => $vendorBreakdown,
        ];
    }

    /**
     * Format cart items for API responses.
     *
     * @param \Illuminate\Support\Collection<int, CartItem> $cartItems
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    protected function formatCartItems($cartItems)
    {
        return $cartItems->map(function (CartItem $item) {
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
    }

    /**
     * Resolve the customer's currently selected saved delivery address.
     */
    protected function resolveSelectedAddress(User $user): ?CustomerAddress
    {
        return CustomerAddress::query()
            ->where('customer_id', $user->id)
            ->where('is_selected', true)
            ->latest('id')
            ->first();
    }

    /**
     * Format a saved customer address into a single delivery address string.
     */
    protected function formatCustomerAddress(CustomerAddress $selectedAddress): string
    {
        $parts = array_filter([
            trim((string) $selectedAddress->address),
            $selectedAddress->landmark ? trim((string) $selectedAddress->landmark) : null,
            $selectedAddress->city ? trim((string) $selectedAddress->city) : null,
            $selectedAddress->state ? trim((string) $selectedAddress->state) : null,
        ]);

        $formatted = implode(', ', $parts);
        $pincode = trim((string) $selectedAddress->pincode);

        return $pincode !== '' ? "{$formatted} - {$pincode}" : $formatted;
    }

    /**
     * Build standardized delivery location and contact details for a customer.
     *
     * @return array<string, mixed>
     */
    protected function buildDeliveryDetails(
        User $user,
        ?string $address = null,
        ?float $lat = null,
        ?float $long = null,
        ?string $mobile = null,
        ?string $alternateMobile = null
    ): array {
        $selectedAddress = $this->resolveSelectedAddress($user);

        $resolvedAddress = $address ?? ($selectedAddress ? $this->formatCustomerAddress($selectedAddress) : $user->address);
        $resolvedLat = $lat ?? ($selectedAddress ? (float) $selectedAddress->lat : ($user->lat !== null ? (float) $user->lat : null));
        $resolvedLong = $long ?? ($selectedAddress ? (float) $selectedAddress->long : ($user->long !== null ? (float) $user->long : null));
        $resolvedMobile = $mobile ?? $user->mobile;
        $resolvedAlternateMobile = $alternateMobile ?? $user->alternate_mobile;

        $missingFields = [];
        if (! is_string($resolvedAddress) || trim($resolvedAddress) === '') {
            $missingFields[] = 'address';
        }
        if ($resolvedLat === null) {
            $missingFields[] = 'lat';
        }
        if ($resolvedLong === null) {
            $missingFields[] = 'long';
        }
        if (! is_string($resolvedMobile) || trim($resolvedMobile) === '') {
            $missingFields[] = 'mobile';
        }

        return [
            'selected_address_id' => $selectedAddress?->id,
            'selected_address' => $selectedAddress,
            'address' => $resolvedAddress,
            'lat' => $resolvedLat,
            'long' => $resolvedLong,
            'mobile' => $resolvedMobile,
            'alternate_mobile' => $resolvedAlternateMobile,
            'is_delivery_ready' => $missingFields === [],
            'missing_fields' => $missingFields,
        ];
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
