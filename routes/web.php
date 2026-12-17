<?php

use App\Http\Controllers\Admin\Catalog\BrandController;
use App\Http\Controllers\Admin\Catalog\CategoryController;
use App\Http\Controllers\Admin\Catalog\ProductController;
use App\Http\Controllers\Admin\Catalog\UnitOfMeasureController;
use App\Http\Controllers\Admin\Catalog\VendorStockController;
use App\Http\Controllers\Admin\Master\BannerController;
use App\Http\Controllers\Admin\Master\CheckoutRuleController;
use App\Http\Controllers\Admin\Master\SupportSettingController;
use App\Http\Controllers\Admin\Onboard\CustomerController;
use App\Http\Controllers\Admin\Onboard\VendorController;
use App\Http\Controllers\Admin\Orders\OrderHistoryController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Item\ItemController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Support\SupportController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Website/Home')->rootView('website'))->name('website.home');
Route::get('/contact-us', fn () => Inertia::render('Website/Contact')->rootView('website'))->name('website.contact');
Route::get('/privacy-policy', fn () => Inertia::render('Website/Legal', ['type' => 'privacy'])->rootView('website'))->name('website.privacy');
Route::get('/terms-conditions', fn () => Inertia::render('Website/Legal', ['type' => 'terms'])->rootView('website'))->name('website.terms');

Route::get('/dashboard', [AdminController::class, 'dashboard'])->middleware(['auth', 'verified'])->name('dashboard');
Route::get('/dashboard_01', [AdminController::class, 'dashboard'])->middleware(['auth', 'verified'])->name('dashboard_01');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/destroy', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::prefix('admin')->name('admin.')->middleware('auth')->group(function () {
    // Onboard Users
    Route::get('vendor-onbaord', [VendorController::class, 'index'])->name('onboard.vendor');
    Route::post('vendors', [VendorController::class, 'store'])->name('vendor.store');
    Route::post('vendors/{vendor}', [VendorController::class, 'update'])->name('vendor.update');
    Route::post('vendors/{vendor}/status', [VendorController::class, 'updateStatus'])->name('vendor.status');
    Route::post('vendors/{vendor}/generate-credentials', [VendorController::class, 'generateCredentials'])->name('vendor.credentials');
    Route::get('cities/{stateId}', [SupportController::class, 'getCities'])->name('cities.by-state');
    
    Route::get('customer-onbaord', [CustomerController::class, 'index'])->name('onboard.customer');
    Route::post('customers', [CustomerController::class, 'store'])->name('customer.store');
    Route::post('customers/{customer}', [CustomerController::class, 'update'])->name('customer.update');
    Route::post('customers/{customer}/status', [CustomerController::class, 'updateStatus'])->name('customer.status');
    Route::post('customers/{customer}/generate-credentials', [CustomerController::class, 'generateCredentials'])->name('customer.credentials');

    // Legacy / Generic Item Route
    Route::get('item', [ItemController::class, 'index'])->name('item');

    // ─── Product / Catalog Master ──────────────────────────────────────
    Route::prefix('catalog')->name('catalog.')->group(function () {
        // Categories & Sub-Categories
        Route::get('categories', [CategoryController::class, 'index'])->name('categories');
        Route::post('categories', [CategoryController::class, 'storeCategory'])->name('categories.store');
        Route::post('categories/{category}', [CategoryController::class, 'updateCategory'])->name('categories.update');
        Route::post('categories/{category}/toggle-status', [CategoryController::class, 'toggleCategoryStatus'])->name('categories.toggle-status');
        Route::delete('categories/{category}', [CategoryController::class, 'destroyCategory'])->name('categories.destroy');

        Route::post('sub-categories', [CategoryController::class, 'storeSubCategory'])->name('sub-categories.store');
        Route::post('sub-categories/{subCategory}', [CategoryController::class, 'updateSubCategory'])->name('sub-categories.update');
        Route::post('sub-categories/{subCategory}/toggle-status', [CategoryController::class, 'toggleSubCategoryStatus'])->name('sub-categories.toggle-status');
        Route::delete('sub-categories/{subCategory}', [CategoryController::class, 'destroySubCategory'])->name('sub-categories.destroy');

        // Units of Measure (UOM)
        Route::get('uoms', [UnitOfMeasureController::class, 'index'])->name('uoms');
        Route::post('uoms', [UnitOfMeasureController::class, 'store'])->name('uoms.store');
        Route::post('uoms/{uom}', [UnitOfMeasureController::class, 'update'])->name('uoms.update');

        // Brands Master
        Route::get('brands', [BrandController::class, 'index'])->name('brands');
        Route::post('brands', [BrandController::class, 'store'])->name('brands.store');
        Route::post('brands/{brand}', [BrandController::class, 'update'])->name('brands.update');

        // Products & Multi-UOM Matrix
        Route::get('products', [ProductController::class, 'index'])->name('products');
        Route::post('products', [ProductController::class, 'store'])->name('products.store');
        Route::post('products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        // Vendor Stock & Pricing Management
        Route::get('vendor-stocks', [VendorStockController::class, 'index'])->name('vendor-stocks');
        Route::post('vendor-stocks', [VendorStockController::class, 'store'])->name('vendor-stocks.store');
        Route::post('vendor-stocks/{vendorProduct}/update', [VendorStockController::class, 'update'])->name('vendor-stocks.update');
        Route::post('vendor-stocks/{vendorProduct}/add-stock', [VendorStockController::class, 'addStock'])->name('vendor-stocks.add-stock');
        Route::post('vendor-stocks/{vendorProduct}/toggle-status', [VendorStockController::class, 'toggleStatus'])->name('vendor-stocks.toggle-status');
    });

    // ─── Master Settings ───────────────────────────────────────────────
    Route::prefix('master')->name('master.')->group(function () {
        Route::get('checkout-rules', [CheckoutRuleController::class, 'index'])->name('checkout-rules');
        Route::post('checkout-rules', [CheckoutRuleController::class, 'update'])->name('checkout-rules.update');

        Route::get('banners', [BannerController::class, 'index'])->name('banners');
        Route::post('banners', [BannerController::class, 'store'])->name('banners.store');
        Route::post('banners/{banner}', [BannerController::class, 'update'])->name('banners.update');
        Route::post('banners/{banner}/toggle-status', [BannerController::class, 'toggleStatus'])->name('banners.toggle-status');
        Route::delete('banners/{banner}', [BannerController::class, 'destroy'])->name('banners.destroy');

        Route::get('support-settings', [SupportSettingController::class, 'index'])->name('support-settings');
        Route::post('support-settings', [SupportSettingController::class, 'update'])->name('support-settings.update');
    });

    // ─── Orders ─────────────────────────────────────────────────────────
    Route::prefix('orders')->name('orders.')->group(function () {
        Route::get('history', [OrderHistoryController::class, 'index'])->name('history');
    });
});

require __DIR__.'/auth.php';
