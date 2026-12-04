<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Location;
use App\Models\Order;
use App\Models\Product;
use App\Models\SubCategory;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerOrderHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;
    protected User $otherCustomer;
    protected VendorProfile $vendor;
    protected Product $product;
    protected UnitOfMeasure $uom;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'vendor', 'guard_name' => 'web']);

        $state = Location::create(['name' => 'Uttar Pradesh', 'parent_id' => 0, 'status' => 'active']);
        $city = Location::create(['name' => 'Lucknow', 'parent_id' => $state->id, 'status' => 'active']);

        $vendorUser = User::create([
            'name' => 'Vendor One',
            'mobile' => '9888888888',
            'email' => 'v1@buildeck.test',
            'role' => 'vendor',
            'status' => 'approved',
            'password' => Hash::make('password'),
        ]);

        $this->vendor = VendorProfile::create([
            'user_id' => $vendorUser->id,
            'vendor_name' => 'Gupta Traders',
            'owner_name' => 'R. Gupta',
            'mobile' => '9888888888',
            'email' => 'v1@buildeck.test',
            'state_id' => $state->id,
            'city_id' => $city->id,
            'basic_delivery_charge' => 100,
            'status' => 'approved',
        ]);

        $this->customer = User::create([
            'name' => 'Customer One',
            'mobile' => '9777777777',
            'email' => 'c1@buildeck.test',
            'role' => 'customer',
            'status' => 'approved',
            'password' => Hash::make('password'),
        ]);

        $this->otherCustomer = User::create([
            'name' => 'Customer Two',
            'mobile' => '9666666666',
            'email' => 'c2@buildeck.test',
            'role' => 'customer',
            'status' => 'approved',
            'password' => Hash::make('password'),
        ]);

        $this->uom = UnitOfMeasure::create([
            'name' => 'Bag',
            'code' => 'BAG',
            'symbol' => 'bag',
            'unit_category' => 'count',
        ]);

        $category = Category::create(['name' => 'Cement', 'slug' => 'cement', 'code' => 'CEM', 'is_active' => true]);
        $subCategory = SubCategory::create([
            'category_id' => $category->id,
            'name' => 'OPC',
            'slug' => 'opc',
            'code' => 'OPC',
            'default_base_uom_id' => $this->uom->id,
            'is_active' => true,
        ]);
        $brand = Brand::create(['name' => 'UltraTech', 'slug' => 'ultratech', 'is_approved_master' => true]);

        $this->product = Product::create([
            'category_id' => $category->id,
            'sub_category_id' => $subCategory->id,
            'brand_id' => $brand->id,
            'base_uom_id' => $this->uom->id,
            'name' => 'UltraTech OPC 53',
            'slug' => 'ultratech-opc-53',
            'sku' => 'UT-53',
            'is_active' => true,
        ]);
    }

    public function test_customer_can_list_and_filter_previous_orders(): void
    {
        $paidOrder = Order::create([
            'order_number' => 'ORD-PAID-001',
            'user_id' => $this->customer->id,
            'items_subtotal' => 800,
            'delivery_charge_total' => 100,
            'platform_fee' => 25,
            'is_platform_fee_waived' => true,
            'payable_platform_fee' => 0,
            'grand_total' => 900,
            'delivery_address' => 'Gomti Nagar, Lucknow',
            'delivery_lat' => 26.8467,
            'delivery_long' => 80.9462,
            'delivery_mobile' => '9777777777',
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
            'paid_at' => now(),
        ]);

        $paidOrder->items()->create([
            'vendor_id' => $this->vendor->id,
            'product_id' => $this->product->id,
            'uom_id' => $this->uom->id,
            'purchase_type' => 'package',
            'quantity' => 2,
            'unit_price' => 400,
            'total_price' => 800,
            'vendor_delivery_charge' => 100,
            'vendor_status' => 'accepted',
        ]);

        $pendingOrder = Order::create([
            'order_number' => 'ORD-PEND-002',
            'user_id' => $this->customer->id,
            'items_subtotal' => 400,
            'delivery_charge_total' => 100,
            'platform_fee' => 25,
            'is_platform_fee_waived' => true,
            'payable_platform_fee' => 0,
            'grand_total' => 500,
            'delivery_address' => 'Indira Nagar, Lucknow',
            'delivery_lat' => 26.88,
            'delivery_long' => 80.99,
            'delivery_mobile' => '9777777777',
            'payment_status' => 'pending',
            'order_status' => 'pending_payment',
        ]);

        $pendingOrder->items()->create([
            'vendor_id' => $this->vendor->id,
            'product_id' => $this->product->id,
            'uom_id' => $this->uom->id,
            'purchase_type' => 'package',
            'quantity' => 1,
            'unit_price' => 400,
            'total_price' => 400,
            'vendor_delivery_charge' => 100,
            'vendor_status' => 'pending_review',
        ]);

        // Another customer's order must never appear
        Order::create([
            'order_number' => 'ORD-OTHER-999',
            'user_id' => $this->otherCustomer->id,
            'items_subtotal' => 400,
            'delivery_charge_total' => 100,
            'platform_fee' => 0,
            'is_platform_fee_waived' => true,
            'payable_platform_fee' => 0,
            'grand_total' => 500,
            'delivery_address' => 'Aliganj, Lucknow',
            'delivery_lat' => 26.89,
            'delivery_long' => 80.94,
            'delivery_mobile' => '9666666666',
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
        ]);

        Sanctum::actingAs($this->customer);

        $allResponse = $this->getJson('/api/customer/orders')->assertOk();
        $allResponse->assertJsonPath('data.summary.total_orders', 2)
            ->assertJsonPath('data.summary.paid_orders', 1)
            ->assertJsonPath('data.summary.pending_payment', 1)
            ->assertJsonCount(2, 'data.orders');

        $paidFiltered = $this->getJson('/api/customer/orders?payment_status=paid&vendor_status=accepted')->assertOk();
        $paidFiltered->assertJsonCount(1, 'data.orders')
            ->assertJsonPath('data.orders.0.order_number', 'ORD-PAID-001');

        $searchFiltered = $this->getJson('/api/customer/orders?search=Indira')->assertOk();
        $searchFiltered->assertJsonCount(1, 'data.orders')
            ->assertJsonPath('data.orders.0.order_number', 'ORD-PEND-002');

        $today = now()->toDateString();
        $dateFiltered = $this->getJson("/api/customer/orders?from_date={$today}&to_date={$today}")->assertOk();
        $dateFiltered->assertJsonCount(2, 'data.orders');
    }

    public function test_customer_can_view_order_detail_and_cannot_view_another_customers_order(): void
    {
        $order = Order::create([
            'order_number' => 'ORD-DET-100',
            'user_id' => $this->customer->id,
            'items_subtotal' => 800,
            'delivery_charge_total' => 100,
            'platform_fee' => 25,
            'is_platform_fee_waived' => true,
            'payable_platform_fee' => 0,
            'grand_total' => 900,
            'delivery_address' => 'Gomti Nagar, Lucknow',
            'delivery_lat' => 26.8467,
            'delivery_long' => 80.9462,
            'delivery_mobile' => '9777777777',
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
            'paid_at' => now(),
        ]);

        $order->items()->create([
            'vendor_id' => $this->vendor->id,
            'product_id' => $this->product->id,
            'uom_id' => $this->uom->id,
            'purchase_type' => 'package',
            'quantity' => 2,
            'unit_price' => 400,
            'total_price' => 800,
            'vendor_delivery_charge' => 100,
            'vendor_status' => 'accepted',
        ]);

        Sanctum::actingAs($this->customer);

        $this->getJson('/api/customer/orders/ORD-DET-100')
            ->assertOk()
            ->assertJsonPath('data.order_number', 'ORD-DET-100')
            ->assertJsonPath('data.payment_details.grand_total', 900)
            ->assertJsonPath('data.vendors.0.vendor_name', 'Gupta Traders')
            ->assertJsonPath('data.vendors.0.vendor_status', 'accepted');

        Sanctum::actingAs($this->otherCustomer);

        $this->getJson('/api/customer/orders/ORD-DET-100')->assertStatus(404);
    }
}
