<?php

namespace App\Services;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\SubCategory;
use App\Models\VendorProfile;
use App\Models\VendorProduct;
use Illuminate\Support\Collection;

class CustomerCatalogService
{
    /**
     * Parse coordinates from separate lat/long or combined latlong string.
     * Example latlong: "(26.38967,80.48587346)" or "26.38967,80.48587346"
     *
     * @return array{lat: float, long: float}|null
     */
    public static function parseCoordinates(mixed $lat, mixed $long, ?string $latlong = null): ?array
    {
        if ($lat !== null && $long !== null && is_numeric($lat) && is_numeric($long)) {
            return [
                'lat' => (float) $lat,
                'long' => (float) $long,
            ];
        }

        if (! empty($latlong)) {
            $cleaned = trim($latlong, "() \t\n\r\0\x0B");
            $parts = explode(',', $cleaned);
            if (count($parts) === 2 && is_numeric(trim($parts[0])) && is_numeric(trim($parts[1]))) {
                return [
                    'lat' => (float) trim($parts[0]),
                    'long' => (float) trim($parts[1]),
                ];
            }
        }

        return null;
    }

    /**
     * Calculate Great-Circle distance between two coordinates in kilometers using Haversine formula.
     */
    public static function haversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371.0; // Earth's mean radius in kilometers
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadius * $c, 2);
    }

    /**
     * Get active & approved vendors serving the customer's location.
     *
     * @return Collection<int, VendorProfile>
     */
    public function getNearbyVendors(?float $customerLat, ?float $customerLong, float $defaultRadius = 25.0): Collection
    {
        $query = VendorProfile::where('status', 'approved')
            ->whereNotNull('lat')
            ->whereNotNull('long');

        if ($customerLat === null || $customerLong === null) {
            // If coordinates are not provided, return all approved vendors with distance as null
            return $query->get()->map(function ($vendor) {
                $vendor->distance_km = null;
                return $vendor;
            });
        }

        // Bounding box pre-filter for performance, respecting the largest configured supply radius
        $maxSupplyRadius = (float) (clone $query)->max('supply_radius');
        $maxRadius = max($defaultRadius, $maxSupplyRadius);
        $latDelta = $maxRadius / 111.0;
        $cosLat = abs(cos(deg2rad($customerLat)));
        $longDelta = $cosLat > 0.01 ? ($maxRadius / (111.0 * $cosLat)) : 180.0;

        if ($latDelta < 90.0 && $longDelta < 180.0
            && ($customerLong - $longDelta) >= -180.0
            && ($customerLong + $longDelta) <= 180.0
        ) {
            $query->whereBetween('lat', [$customerLat - $latDelta, $customerLat + $latDelta])
                ->whereBetween('long', [$customerLong - $longDelta, $customerLong + $longDelta]);
        }

        $vendors = $query->get();

        return $vendors->filter(function ($vendor) use ($customerLat, $customerLong, $defaultRadius) {
            $distance = self::haversineDistance($customerLat, $customerLong, (float) $vendor->lat, (float) $vendor->long);
            $vendor->distance_km = $distance;

            $allowedRadius = (float) ($vendor->supply_radius && (float) $vendor->supply_radius > 0
                ? $vendor->supply_radius
                : $defaultRadius);

            return $distance <= $allowedRadius;
        })->sortBy('distance_km')->values();
    }

    /**
     * Get distinct master products available across nearby vendors.
     * Returns minimal card format: id, name, brand_name, cover_image_url, base_uom, available_vendors_count, starting_price.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getNearbyItems(
        ?float $customerLat,
        ?float $customerLong,
        ?int $categoryId = null,
        ?string $search = null,
        bool $featuredOnly = false,
        bool $dealsOfWeekOnly = false
    ): array {
        $vendors = $this->getNearbyVendors($customerLat, $customerLong);
        $vendorIds = $vendors->pluck('id')->all();

        if (empty($vendorIds)) {
            return [];
        }

        // Fetch vendor products that are marked available
        $vendorProducts = VendorProduct::with(['vendor', 'product.brand', 'product.subCategory', 'product.uomPrices', 'uomPrices.productUomPrice'])
            ->whereIn('vendor_id', $vendorIds)
            ->where('is_available', true)
            ->when($featuredOnly, function ($query) {
                $query->whereHas('product', function ($pQuery) {
                    $pQuery->where('is_featured', true);
                });
            })
            ->when($dealsOfWeekOnly, function ($query) {
                $query->whereHas('product', function ($pQuery) {
                    $pQuery->where('is_deal_of_week', true);
                });
            })
            ->when($search, function ($query, $term) {
                $query->whereHas('product', function ($pQuery) use ($term) {
                    $pQuery->where('name', 'like', "%{$term}%")
                        ->orWhereHas('brand', function ($bQuery) use ($term) {
                            $bQuery->where('name', 'like', "%{$term}%");
                        });
                });
            })
            ->when($categoryId, function ($query, $catId) {
                $query->whereHas('product.subCategory', function ($scQuery) use ($catId) {
                    $scQuery->where('category_id', $catId);
                });
            })
            ->get();

        $grouped = $vendorProducts->groupBy('product_id');
        $items = [];

        foreach ($grouped as $productId => $vpGroup) {
            $firstVp = $vpGroup->first();
            $product = $firstVp->product;

            if (! $product || ! $product->is_active) {
                continue;
            }

            $availableVendorsCount = $vpGroup->pluck('vendor_id')->unique()->count();
            $startingPrice = (float) $vpGroup->min('amount');

            // Compute lowest active variant price, matching MRP, discount %, and bulk best price
            $activeVariants = $vpGroup->flatMap(fn ($vp) => $vp->uomPrices->where('is_active', true));
            $bestVariant = $activeVariants->sortBy('selling_price')->first();
            $displayPrice = $bestVariant ? (float) $bestVariant->selling_price : $startingPrice;
            $displayMrp = $bestVariant?->mrp
                ? (float) $bestVariant->mrp
                : ($vpGroup->whereNotNull('mrp')->min('mrp') ? (float) $vpGroup->whereNotNull('mrp')->min('mrp') : null);
            $discountPercent = ($displayMrp && $displayMrp > $displayPrice)
                ? (int) round((($displayMrp - $displayPrice) / $displayMrp) * 100)
                : 0;
            $bulkPrice = $bestVariant?->bulk_discount_price
                ? (float) $bestVariant->bulk_discount_price
                : ($bestVariant?->productUomPrice?->bulk_discount_price ? (float) $bestVariant->productUomPrice->bulk_discount_price : null);
            $bulkMinQty = $bestVariant?->bulk_min_qty
                ? (float) $bestVariant->bulk_min_qty
                : ($bestVariant?->productUomPrice?->bulk_min_qty ? (float) $bestVariant->productUomPrice->bulk_min_qty : null);

            $optionsCount = $activeVariants->isNotEmpty()
                ? $activeVariants->unique(fn ($u) => $u->product_uom_price_id ?: $u->id)->count()
                : $product->uomPrices->count();
            $schema = $product->variant_attributes_schema ?? [];
            $hasVariants = ! empty($schema) || $optionsCount > 1;
            $deliveryEta = $firstVp->vendor?->delivery_eta_text ?: '60 Mins';

            $items[] = [
                'id' => $product->id,
                'name' => $product->name,
                'brand_name' => $product->brand?->name ?? '',
                'cover_image_url' => $product->cover_image_url,
                'gallery_image_urls' => $product->gallery_image_urls,
                'base_uom' => $product->baseUom?->name ?? '',
                'base_uom_symbol' => $product->baseUom?->symbol ?? '',
                'available_vendors_count' => $availableVendorsCount,
                'starting_price' => round($displayPrice, 2),
                'mrp' => $displayMrp ? round($displayMrp, 2) : null,
                'discount_percent' => $discountPercent,
                'bulk_discount_price' => $bulkPrice ? round($bulkPrice, 2) : null,
                'bulk_min_qty' => $bulkMinQty,
                'tax_label' => $product->tax_label ?: 'Incl GST',
                'highlight_tags' => $product->highlight_tags ?? [],
                'delivery_eta_text' => $deliveryEta,
                'has_variants' => $hasVariants,
                'options_count' => $optionsCount,
                'is_featured' => (bool) $product->is_featured,
                'is_deal_of_week' => (bool) $product->is_deal_of_week,
                'deal_sort_order' => (int) $product->deal_sort_order,
                'badge_text' => $product->badge_text,
            ];
        }

        if ($dealsOfWeekOnly) {
            usort($items, fn (array $a, array $b) => $a['deal_sort_order'] <=> $b['deal_sort_order']);
        }

        return $items;
    }

    /**
     * Get Deals Of The Week section payload for customer homescreen.
     *
     * @return array<string, mixed>
     */
    public function getDealsOfTheWeek(?float $customerLat, ?float $customerLong): array
    {
        $items = $this->getNearbyItems($customerLat, $customerLong, null, null, false, true);
        $count = count($items);

        return [
            'title' => 'Deals Of The Week',
            'subtitle' => "{$count} products at our lowest ever price",
            'items' => $items,
        ];
    }

    /**
     * Get complete product details with all nearby vendors supplying this product in customer's area.
     *
     * @return array<string, mixed>|null
     */
    public function getItemDetailsWithNearbyVendors(int $productId, ?float $customerLat, ?float $customerLong): ?array
    {
        $product = Product::with(['brand', 'baseUom', 'subCategory.category', 'uomPrices.uom'])
            ->where('is_active', true)
            ->find($productId);

        if (! $product) {
            return null;
        }

        $vendors = $this->getNearbyVendors($customerLat, $customerLong);
        $vendorMap = $vendors->keyBy('id');
        $vendorIds = $vendors->pluck('id')->all();

        $vendorProducts = VendorProduct::with(['vendor', 'uomPrices.uom', 'uomPrices.productUomPrice.product'])
            ->where('product_id', $productId)
            ->whereIn('vendor_id', $vendorIds)
            ->where('is_available', true)
            ->get();

        $nearbyVendors = [];
        foreach ($vendorProducts as $vp) {
            $vendor = $vendorMap->get($vp->vendor_id) ?? $vp->vendor;
            if (! $vendor) {
                continue;
            }

            $activeVendorUoms = $vp->uomPrices->where('is_active', true);

            // Check if loose sale is allowed in vendor UOM overrides or master UOM rules
            $allowsLooseSale = $activeVendorUoms->contains('allow_loose_sale', true)
                || $product->uomPrices->contains('allow_loose_sale', true);

            $nearbyVendors[] = [
                'vendor_id' => $vendor->id,
                'vendor_name' => $vendor->vendor_name,
                'owner_name' => $vendor->owner_name,
                'address' => $vendor->address,
                'distance_km' => $vendor->distance_km ?? null,
                'is_in_stock' => (bool) $vp->is_available,
                'starting_price' => round((float) $vp->amount, 2),
                'mrp' => $vp->mrp ? round((float) $vp->mrp, 2) : null,
                'allows_loose_sale' => (bool) $allowsLooseSale,
                'variants' => $activeVendorUoms->map(fn ($up) => [
                    'vendor_product_uom_id' => $up->id,
                    'product_uom_price_id' => $up->product_uom_price_id,
                    'uom_id' => $up->uom_id,
                    'uom_name' => $up->uom?->name,
                    'uom_symbol' => $up->uom?->symbol,
                    'variant_label' => $up->variant_label,
                    'variant_attributes' => $up->productUomPrice?->variant_attributes,
                    'variant_image_url' => $up->productUomPrice?->variant_image_url ?? $product->cover_image_url,
                    'selling_price' => round((float) $up->selling_price, 2),
                    'mrp' => $up->mrp ? round((float) $up->mrp, 2) : null,
                    'bulk_discount_price' => $up->bulk_discount_price ? round((float) $up->bulk_discount_price, 2) : null,
                    'bulk_min_qty' => $up->bulk_min_qty ? (float) $up->bulk_min_qty : null,
                    'stock' => $up->stock !== null ? (float) $up->stock : null,
                    'allow_loose_sale' => (bool) $up->allow_loose_sale,
                    'min_order_qty' => (float) $up->min_order_qty,
                    'step_qty' => (float) $up->step_qty,
                    'pack_contain_qty' => $up->pack_contain_qty ? (float) $up->pack_contain_qty : null,
                    'is_default' => (bool) $up->is_default_selling_unit,
                ])->values(),
                'rating' => 4.5,
            ];
        }

        // Sort vendors: nearest first
        usort($nearbyVendors, function ($a, $b) {
            if ($a['distance_km'] === null) {
                return 1;
            }
            if ($b['distance_km'] === null) {
                return -1;
            }
            return $a['distance_km'] <=> $b['distance_km'];
        });

        return [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'sku' => $product->sku,
                'brand' => $product->brand ? [
                    'id' => $product->brand->id,
                    'name' => $product->brand->name,
                    'logo_url' => $product->brand->logo_url,
                ] : null,
                'category' => $product->subCategory?->category ? [
                    'id' => $product->subCategory->category->id,
                    'name' => $product->subCategory->category->name,
                ] : null,
                'sub_category' => $product->subCategory ? [
                    'id' => $product->subCategory->id,
                    'name' => $product->subCategory->name,
                ] : null,
                'cover_image_url' => $product->cover_image_url,
                'gallery_image_urls' => $product->gallery_image_urls,
                'base_uom' => $product->baseUom?->name,
                'base_uom_symbol' => $product->baseUom?->symbol,
                'description' => $product->description,
                'specifications' => $product->specifications,
                'faqs' => $product->faqs ?? [],
                'returns_policy' => $product->returns_policy,
                'highlight_tags' => $product->highlight_tags ?? [],
                'tax_label' => $product->tax_label ?: 'Incl GST',
                'variant_attributes_schema' => $product->variant_attributes_schema ?? [],
                'accordions' => [
                    [
                        'key' => 'product_highlights',
                        'title' => 'Product Highlights',
                        'type' => 'key_value',
                        'content' => $product->specifications ?? [],
                    ],
                    [
                        'key' => 'product_description',
                        'title' => 'Product Description',
                        'type' => 'text',
                        'content' => $product->description ?? '',
                    ],
                    [
                        'key' => 'faqs',
                        'title' => 'FAQs',
                        'type' => 'faq_list',
                        'content' => $product->faqs ?? [],
                    ],
                    [
                        'key' => 'returns_exchange_policy',
                        'title' => 'Returns & Exchange Policy',
                        'type' => 'text',
                        'content' => $product->returns_policy ?? 'Standard 100% genuine replacement guarantee for damaged or defective items.',
                    ],
                ],
            ],
            'nearby_vendors' => $nearbyVendors,
        ];
    }

    /**
     * Get list of nearby approved vendor shops for the Vendor Shop directory tab.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getVendorShopsList(
        ?float $customerLat,
        ?float $customerLong,
        ?string $search = null
    ): array {
        $vendors = $this->getNearbyVendors($customerLat, $customerLong);

        if ($search) {
            $term = mb_strtolower($search);
            $vendors = $vendors->filter(function ($vendor) use ($term) {
                return str_contains(mb_strtolower((string) $vendor->vendor_name), $term)
                    || str_contains(mb_strtolower((string) $vendor->owner_name), $term)
                    || str_contains(mb_strtolower((string) $vendor->address), $term);
            })->values();
        }

        $vendorIds = $vendors->pluck('id')->all();
        $productCounts = empty($vendorIds)
            ? collect()
            : VendorProduct::whereIn('vendor_id', $vendorIds)
                ->where('is_available', true)
                ->whereHas('product', fn ($q) => $q->where('is_active', true))
                ->selectRaw('vendor_id, COUNT(*) as total')
                ->groupBy('vendor_id')
                ->pluck('total', 'vendor_id');

        return $vendors->map(function ($vendor) use ($productCounts) {
            return [
                'id' => $vendor->id,
                'vendor_name' => $vendor->vendor_name,
                'owner_name' => $vendor->owner_name,
                'address' => $vendor->address,
                'shop_banner_url' => $vendor->shop_banner_url,
                'distance_km' => $vendor->distance_km ?? null,
                'available_products_count' => (int) ($productCounts->get($vendor->id) ?? 0),
                'rating' => 4.5,
            ];
        })->values()->all();
    }

    /**
     * Get Vendor Shop details along with all available products and active variants.
     *
     * @return array<string, mixed>|null
     */
    public function getVendorShopProducts(
        int $vendorId,
        ?float $customerLat,
        ?float $customerLong,
        ?int $categoryId = null,
        ?string $search = null
    ): ?array {
        $vendor = VendorProfile::where('status', 'approved')->find($vendorId);
        if (! $vendor) {
            return null;
        }

        $distanceKm = null;
        if ($customerLat !== null && $customerLong !== null && $vendor->lat !== null && $vendor->long !== null) {
            $distanceKm = self::haversineDistance(
                $customerLat,
                $customerLong,
                (float) $vendor->lat,
                (float) $vendor->long
            );
        }

        $vendorProducts = VendorProduct::with([
            'product.brand',
            'product.subCategory.category',
            'product.uomPrices.uom',
            'uomPrices.uom',
        ])
            ->where('vendor_id', $vendor->id)
            ->where('is_available', true)
            ->whereHas('product', function ($pQuery) use ($search, $categoryId) {
                $pQuery->where('is_active', true);

                if ($search) {
                    $pQuery->where(function ($sub) use ($search) {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', "%{$search}%"));
                    });
                }

                if ($categoryId) {
                    $pQuery->whereHas('subCategory', fn ($sc) => $sc->where('category_id', $categoryId));
                }
            })
            ->get();

        $products = $vendorProducts->map(function (VendorProduct $vp) {
            $product = $vp->product;
            $activeVendorUoms = $vp->uomPrices->where('is_active', true);
            $variants = $activeVendorUoms->isNotEmpty() ? $activeVendorUoms : $product->uomPrices;

            return [
                'vendor_product_id' => $vp->id,
                'product_id' => $product->id,
                'name' => $product->name,
                'brand_name' => $product->brand?->name ?? '',
                'category' => $product->subCategory?->category?->name,
                'sub_category' => $product->subCategory?->name,
                'cover_image_url' => $product->cover_image_url,
                'starting_price' => round((float) $vp->amount, 2),
                'mrp' => $vp->mrp ? round((float) $vp->mrp, 2) : null,
                'is_featured' => (bool) $product->is_featured,
                'badge_text' => $product->badge_text,
                'is_in_stock' => true,
                'allows_loose_sale' => (bool) $variants->contains('allow_loose_sale', true),
                'variants' => $variants->map(function ($up) {
                    $isVendorUom = $up instanceof \App\Models\VendorProductUom;

                    return [
                        'vendor_product_uom_id' => $isVendorUom ? $up->id : null,
                        'product_uom_price_id' => $isVendorUom ? $up->product_uom_price_id : $up->id,
                        'uom_id' => $up->uom_id,
                        'uom_name' => $up->uom?->name,
                        'uom_symbol' => $up->uom?->symbol,
                        'variant_label' => $up->variant_label,
                        'selling_price' => round((float) $up->selling_price, 2),
                        'mrp' => $up->mrp ? round((float) $up->mrp, 2) : null,
                        'allow_loose_sale' => (bool) $up->allow_loose_sale,
                        'min_order_qty' => (float) $up->min_order_qty,
                        'step_qty' => (float) $up->step_qty,
                        'pack_contain_qty' => $up->pack_contain_qty ? (float) $up->pack_contain_qty : null,
                        'is_default' => (bool) $up->is_default_selling_unit,
                    ];
                })->values(),
            ];
        })->values()->all();

        return [
            'vendor' => [
                'id' => $vendor->id,
                'vendor_name' => $vendor->vendor_name,
                'owner_name' => $vendor->owner_name,
                'address' => $vendor->address,
                'mobile' => $vendor->mobile,
                'shop_banner_url' => $vendor->shop_banner_url,
                'distance_km' => $distanceKm,
                'rating' => 4.5,
            ],
            'total_products' => count($products),
            'products' => $products,
        ];
    }

    /**
     * Get all active master categories ordered for display.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCategories(): array
    {
        return Category::where('is_active', true)
            ->withCount(['subCategories' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('display_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'code' => $category->code,
                'slug' => $category->slug,
                'icon' => $category->icon,
                'image' => $category->image,
                'image_url' => $category->image_url,
                'display_order' => $category->display_order,
                'sub_categories_count' => (int) $category->sub_categories_count,
            ])
            ->values()
            ->all();
    }

    /**
     * Get a category's active sub-categories along with their active items list.
     *
     * @return array<string, mixed>|null
     */
    public function getCategorySubCategoriesWithItems(
        int $categoryId,
        ?float $customerLat = null,
        ?float $customerLong = null,
        ?string $search = null
    ): ?array {
        $nearbyVendorIds = $this->getNearbyVendors($customerLat, $customerLong)
            ->pluck('id')
            ->all();

        $category = Category::where('is_active', true)
            ->with([
                'subCategories' => function ($subQuery) use ($search, $nearbyVendorIds) {
                    $subQuery->where('is_active', true)
                        ->orderBy('display_order')
                        ->orderBy('id')
                        ->with([
                            'products' => function ($productQuery) use ($search, $nearbyVendorIds) {
                                $productQuery->where('is_active', true)
                                    ->when($search, function ($q, $term) {
                                        $q->where(function ($sub) use ($term) {
                                            $sub->where('name', 'like', "%{$term}%")
                                                ->orWhereHas('brand', fn ($bQuery) => $bQuery->where('name', 'like', "%{$term}%"));
                                        });
                                    })
                                    ->with([
                                        'brand',
                                        'baseUom',
                                        'vendorProducts' => function ($vpQuery) use ($nearbyVendorIds) {
                                            $vpQuery->where('is_available', true)
                                                ->whereIn('vendor_id', empty($nearbyVendorIds) ? [-1] : $nearbyVendorIds);
                                        },
                                    ])
                                    ->orderBy('id');
                            },
                        ]);
                },
            ])
            ->find($categoryId);

        if (! $category) {
            return null;
        }

        $subCategoriesData = $category->subCategories->map(function (SubCategory $subCategory) {
            $items = $subCategory->products->map(function (Product $product) {
                $vpGroup = $product->vendorProducts;
                $availableVendorsCount = $vpGroup->pluck('vendor_id')->unique()->count();
                $startingPrice = $vpGroup->isNotEmpty() ? round((float) $vpGroup->min('amount'), 2) : null;

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'sku' => $product->sku,
                    'brand_name' => $product->brand?->name ?? '',
                    'cover_image_url' => $product->cover_image_url,
                    'base_uom' => $product->baseUom?->name ?? '',
                    'base_uom_symbol' => $product->baseUom?->symbol ?? '',
                    'available_vendors_count' => $availableVendorsCount,
                    'starting_price' => $startingPrice,
                    'is_featured' => (bool) $product->is_featured,
                    'badge_text' => $product->badge_text,
                ];
            })->values()->all();

            return [
                'id' => $subCategory->id,
                'name' => $subCategory->name,
                'code' => $subCategory->code,
                'slug' => $subCategory->slug,
                'display_order' => $subCategory->display_order,
                'total_items' => count($items),
                'items' => $items,
            ];
        })->values()->all();

        return [
            'category' => [
                'id' => $category->id,
                'name' => $category->name,
                'code' => $category->code,
                'slug' => $category->slug,
                'icon' => $category->icon,
                'image' => $category->image,
                'image_url' => $category->image_url,
            ],
            'total_sub_categories' => count($subCategoriesData),
            'sub_categories' => $subCategoriesData,
        ];
    }

    /**
     * Get active promotional banners ordered for display.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getBanners(?string $placement = null): array
    {
        return Banner::query()
            ->where('is_active', true)
            ->when($placement, fn ($query, $value) => $query->where('placement', $value))
            ->orderBy('display_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Banner $banner) => [
                'id' => $banner->id,
                'placement' => $banner->placement,
                'title' => $banner->title,
                'subtitle' => $banner->subtitle,
                'cta_text' => $banner->cta_text,
                'image_url' => $banner->image_url,
                'highlights' => $banner->highlights,
                'action_type' => $banner->action_type,
                'action_target' => $banner->action_target,
                'display_order' => $banner->display_order,
                'is_active' => (bool) $banner->is_active,
            ])
            ->values()
            ->all();
    }
}
