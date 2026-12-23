<?php

use App\Http\Controllers\Api\ApiSupportController;
use App\Http\Controllers\Api\CashfreePaymentController;
use App\Http\Controllers\Api\CustomerAddressController;
use App\Http\Controllers\Api\CustomerAuthController;
use App\Http\Controllers\Api\CustomerCartController;
use App\Http\Controllers\Api\CustomerOrderController;
use App\Http\Controllers\Api\CustomerProductCatalogController;
use App\Http\Controllers\Api\CustomerWalletController;
use App\Http\Controllers\Api\FcmTokenController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\VendorAuthController;
use App\Http\Controllers\Api\Vendor\VendorOrderController;
use App\Http\Controllers\Api\Vendor\VendorProductManagementController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('locations/states', [ApiSupportController::class, 'getStates']);
Route::get('locations/cities/{stateId}', [ApiSupportController::class, 'getCities']);

// Cashfree Payment Gateway Webhook & Redirect Callback
Route::post('webhooks/cashfree', [CashfreePaymentController::class, 'webhook']);
Route::post('customer/payments/cashfree/callback', [CashfreePaymentController::class, 'webhook']);
Route::get('customer/payments/cashfree/callback', [CashfreePaymentController::class, 'callback']);

// Vendor APIs
Route::prefix('vendor')->group(function () {
    Route::post('register', [VendorAuthController::class, 'register']);
    Route::post('login', [VendorAuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('profile', [VendorAuthController::class, 'profile']);
        Route::post('profile', [VendorAuthController::class, 'updateProfile']);
        Route::post('fcm-token', [FcmTokenController::class, 'update']);
        Route::post('fcm-token/remove', [FcmTokenController::class, 'destroy']);
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::post('logout', [VendorAuthController::class, 'logout']);

        // Vendor Product & Stock Management
        Route::prefix('products')->group(function () {
            Route::get('filter-options', [VendorProductManagementController::class, 'filterOptions']);
            Route::get('catalog', [VendorProductManagementController::class, 'catalog']);
            Route::get('my-inventory', [VendorProductManagementController::class, 'myInventory']);
            Route::post('add-to-inventory', [VendorProductManagementController::class, 'addToInventory']);
            Route::post('{id}/update', [VendorProductManagementController::class, 'updateStockAndAmount']);
            Route::post('{id}/add-stock', [VendorProductManagementController::class, 'addStock']);
            Route::post('{id}/toggle-status', [VendorProductManagementController::class, 'toggleStatus']);
            Route::post('{id}/remove', [VendorProductManagementController::class, 'removeFromInventory']);
            Route::delete('{id}', [VendorProductManagementController::class, 'removeFromInventory']);
            Route::get('{id}/stock-ledger', [VendorProductManagementController::class, 'stockLedger']);
        });

        // Vendor Order Review & Acceptance
        Route::prefix('orders')->group(function () {
            Route::get('/', [VendorOrderController::class, 'index']);
            Route::get('{orderId}', [VendorOrderController::class, 'show']);
            Route::post('{orderId}/accept', [VendorOrderController::class, 'accept']);
            Route::post('{orderId}/reject', [VendorOrderController::class, 'reject']);
        });
    });
});

// Customer APIs
Route::prefix('customer')->group(function () {
    Route::post('register', [CustomerAuthController::class, 'register']);
    Route::post('login', [CustomerAuthController::class, 'login']);

    // Geo-Location Catalog & Product Details with Nearby Vendors
    Route::get('home', [CustomerProductCatalogController::class, 'home']);
    Route::get('banners', [CustomerProductCatalogController::class, 'banners']);
    Route::get('config', [CustomerProductCatalogController::class, 'config']);
    Route::get('categories', [CustomerProductCatalogController::class, 'categories']);
    Route::get('categories/{categoryId}/sub-categories', [CustomerProductCatalogController::class, 'categorySubCategories']);
    Route::get('catalog', [CustomerProductCatalogController::class, 'catalog']);
    Route::get('products/{productId}', [CustomerProductCatalogController::class, 'productDetails']);

    // Vendor Shop Directory & Selected Vendor's Products
    Route::get('vendors', [CustomerProductCatalogController::class, 'vendors']);
    Route::get('vendors/{vendorId}/shop', [CustomerProductCatalogController::class, 'vendorShop']);

    // Dynamic Multi-UOM Pricing Modal for Add-To-Cart
    Route::get('products/{productId}/pricing-modal', [CustomerCartController::class, 'pricingModal']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('profile', [CustomerAuthController::class, 'profile']);
        Route::post('profile', [CustomerAuthController::class, 'updateProfile']);
        Route::post('fcm-token', [FcmTokenController::class, 'update']);
        Route::post('fcm-token/remove', [FcmTokenController::class, 'destroy']);
        Route::post('logout', [CustomerAuthController::class, 'logout']);

        // Cart Management & Checkout
        Route::get('cart', [CustomerCartController::class, 'getCart']);
        Route::post('cart/add', [CustomerCartController::class, 'addToCart']);
        Route::post('cart/{id}/remove', [CustomerCartController::class, 'removeFromCart']);
        Route::get('checkout/summary', [CustomerCartController::class, 'checkoutSummary']);
        Route::post('checkout', [CustomerCartController::class, 'checkout']);
        Route::get('orders', [CustomerOrderController::class, 'index']);
        Route::get('orders/{orderNumber}', [CustomerOrderController::class, 'show']);
        Route::get('orders/{orderNumber}/payment-status', [CashfreePaymentController::class, 'status']);
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'markAsRead']);

        // Customer Delivery Addresses
        Route::get('addresses', [CustomerAddressController::class, 'index']);
        Route::post('addresses', [CustomerAddressController::class, 'store']);
        Route::post('addresses/{id}/select', [CustomerAddressController::class, 'select']);

        // Customer Wallet (Placeholder-ready; activation & top-up in future phase)
        Route::get('wallet', [CustomerWalletController::class, 'index']);

    });
});
