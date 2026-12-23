<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SupportSetting;
use App\Services\CustomerCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerProductCatalogController extends Controller
{
    public function __construct(
        protected CustomerCatalogService $catalogService
    ) {}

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
     * Get geo-located items catalog for customers based on coordinates.
     *
     * GET /api/customer/catalog?lat=26.38967&long=80.48587346&search=cement&category_id=1
     */
    public function catalog(Request $request): JsonResponse
    {
        $coords = CustomerCatalogService::parseCoordinates(
            $request->input('lat'),
            $request->input('long'),
            $request->input('latlong')
        );

        // Fallback to authenticated user's coordinates if not passed in query
        if (! $coords && $request->user()) {
            $user = $request->user();
            if ($user->lat !== null && $user->long !== null) {
                $coords = [
                    'lat' => (float) $user->lat,
                    'long' => (float) $user->long,
                ];
            }
        }

        $categoryId = $request->integer('category_id') ?: null;
        $search = $request->string('search')->toString() ?: null;
        $featuredOnly = $request->boolean('featured') || $request->boolean('is_featured');
        $dealsOfWeekOnly = $request->boolean('deals_of_week') || $request->boolean('is_deal_of_week');

        $items = $this->catalogService->getNearbyItems(
            $coords['lat'] ?? null,
            $coords['long'] ?? null,
            $categoryId,
            $search,
            $featuredOnly,
            $dealsOfWeekOnly
        );

        return $this->successResponse('Nearby items fetched successfully.', [
            'customer_location' => $coords,
            'total_items' => count($items),
            'items' => $items,
        ]);
    }

    /**
     * Get complete product details and list of all nearby vendors providing this item.
     *
     * GET /api/customer/products/{productId}?lat=26.38967&long=80.48587346
     */
    public function productDetails(Request $request, int $productId): JsonResponse
    {
        $coords = CustomerCatalogService::parseCoordinates(
            $request->input('lat'),
            $request->input('long'),
            $request->input('latlong')
        );

        // Fallback to authenticated user's coordinates if not passed in query
        if (! $coords && $request->user()) {
            $user = $request->user();
            if ($user->lat !== null && $user->long !== null) {
                $coords = [
                    'lat' => (float) $user->lat,
                    'long' => (float) $user->long,
                ];
            }
        }

        $details = $this->catalogService->getItemDetailsWithNearbyVendors(
            $productId,
            $coords['lat'] ?? null,
            $coords['long'] ?? null
        );

        if (! $details) {
            return $this->errorResponse('Product not found or currently inactive.', 404);
        }

        $details['customer_location'] = $coords;

        return $this->successResponse('Product details and nearby vendors loaded.', $details);
    }

    /**
     * List nearby approved vendors for the Vendor Shop tab.
     *
     * GET /api/customer/vendors?lat=26.8467&long=80.9462&search=gupta
     */
    public function vendors(Request $request): JsonResponse
    {
        $coords = $this->resolveCoordinates($request);
        $search = $request->string('search')->toString() ?: null;

        $vendors = $this->catalogService->getVendorShopsList(
            $coords['lat'] ?? null,
            $coords['long'] ?? null,
            $search
        );

        return $this->successResponse('Vendor shops fetched successfully.', [
            'customer_location' => $coords,
            'total_vendors' => count($vendors),
            'vendors' => $vendors,
        ]);
    }

    /**
     * Get a specific vendor's shop and all their available products.
     *
     * GET /api/customer/vendors/{vendorId}/shop?lat=26.8467&long=80.9462&search=sugar&category_id=1
     */
    public function vendorShop(Request $request, int $vendorId): JsonResponse
    {
        $coords = $this->resolveCoordinates($request);
        $categoryId = $request->integer('category_id') ?: null;
        $search = $request->string('search')->toString() ?: null;

        $shop = $this->catalogService->getVendorShopProducts(
            $vendorId,
            $coords['lat'] ?? null,
            $coords['long'] ?? null,
            $categoryId,
            $search
        );

        if (! $shop) {
            return $this->errorResponse('Vendor shop not found or not approved.', 404);
        }

        $shop['customer_location'] = $coords;

        return $this->successResponse('Vendor shop products loaded successfully.', $shop);
    }

    /**
     * Get all active categories.
     *
     * GET /api/customer/categories
     */
    public function categories(): JsonResponse
    {
        $categories = $this->catalogService->getCategories();

        return $this->successResponse('Categories fetched successfully.', [
            'total_categories' => count($categories),
            'categories' => $categories,
        ]);
    }

    /**
     * Get a category's active sub-categories along with their items list.
     *
     * GET /api/customer/categories/{categoryId}/sub-categories?lat=26.8467&long=80.9462&search=cement
     */
    public function categorySubCategories(Request $request, int $categoryId): JsonResponse
    {
        $coords = $this->resolveCoordinates($request);
        $search = $request->string('search')->toString() ?: null;

        $data = $this->catalogService->getCategorySubCategoriesWithItems(
            $categoryId,
            $coords['lat'] ?? null,
            $coords['long'] ?? null,
            $search
        );

        if (! $data) {
            return $this->errorResponse('Category not found or currently inactive.', 404);
        }

        $data['customer_location'] = $coords;

        return $this->successResponse('Category sub-categories and items fetched successfully.', $data);
    }

    /**
     * Get active promotional banners for customer homescreen.
     *
     * GET /api/customer/banners?placement=hero
     */
    public function banners(Request $request): JsonResponse
    {
        $placement = $request->string('placement')->toString() ?: null;
        $banners = $this->catalogService->getBanners($placement);

        return $this->successResponse('Banners fetched successfully.', $banners);
    }

    /**
     * Get customer application configuration (including support contact details).
     *
     * GET /api/customer/config
     */
    public function config(): JsonResponse
    {
        return $this->successResponse('Configuration fetched successfully.', [
            'support' => SupportSetting::current()->toApiArray(),
            'wallet' => [
                'is_enabled' => false,
                'currency' => 'INR',
            ],
        ]);
    }

    /**
     * Get aggregated customer homescreen payload (banners, categories, featured products, support config).
     *
     * GET /api/customer/home?lat=26.8467&long=80.9462
     */
    public function home(Request $request): JsonResponse
    {
        $coords = $this->resolveCoordinates($request);

        return $this->successResponse('Home data fetched successfully.', [
            'customer_location' => $coords,
            'banners' => $this->catalogService->getBanners(),
            'categories' => $this->catalogService->getCategories(),
            'featured_products' => $this->catalogService->getNearbyItems(
                $coords['lat'] ?? null,
                $coords['long'] ?? null,
                null,
                null,
                true
            ),
            'deals_of_the_week' => $this->catalogService->getDealsOfTheWeek(
                $coords['lat'] ?? null,
                $coords['long'] ?? null
            ),
            'support' => SupportSetting::current()->toApiArray(),
        ]);
    }

    /**
     * Resolve customer coordinates from request query or authenticated user profile.
     *
     * @return array{lat: float, long: float}|null
     */
    protected function resolveCoordinates(Request $request): ?array
    {
        $coords = CustomerCatalogService::parseCoordinates(
            $request->input('lat'),
            $request->input('long'),
            $request->input('latlong')
        );

        if (! $coords && $request->user()) {
            $user = $request->user();
            if ($user->lat !== null && $user->long !== null) {
                $coords = [
                    'lat' => (float) $user->lat,
                    'long' => (float) $user->long,
                ];
            }
        }

        return $coords;
    }
}
