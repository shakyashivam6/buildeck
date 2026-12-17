<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\CheckoutRule;
use App\Models\CustomerAddress;
use App\Models\Location;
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

class CheckoutRuleAndCartCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $customer;
    protected VendorProfile $vendorProfile;
    protected Product $product;
    protected UnitOfMeasure $uom;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'vendor', 'guard_name' => 'web']);

        $this->admin = User::create([
            'name' => 'Admin User',
            'mobile' => '9999999999',
            'email' => 'admin@buildeck.test',
            'role' => 'admin',
            'status' => 'approved',
            'password' => Hash::make('password'),
        ]);

        $state = Location::create([
            'name' => 'Uttar Pradesh',
            'parent_id' => 0,
            'status' => 'active',
        ]);

        $city = Location::create([
            'name' => 'Lucknow',
            'parent_id' => $state->id,
            'status' => 'active',
        ]);

        $vendorUser = User::create([
            'name' => 'Vendor User',
            'mobile' => '9888888888',
            'email' => 'vendor@buildeck.test',
            'role' => 'vendor',
            'status' => 'approved',
            'password' => Hash::make('password'),
        ]);

        $this->vendorProfile = VendorProfile::create([
            'user_id' => $vendorUser->id,
            'vendor_name' => 'BuildMart Supplies',
            'owner_name' => 'Vendor Owner',
            'mobile' => '9888888888',
            'email' => 'vendor@buildeck.test',
            'state_id' => $state->id,
            'city_id' => $city->id,
            'status' => 'approved',
        ]);

        $this->customer = User::create([
            'name' => 'Customer User',
            'mobile' => '9777777777',
            'email' => 'customer@buildeck.test',
            'role' => 'customer',
            'status' => 'approved',
            'password' => Hash::make('password'),
            'state_id' => $state->id,
            'city_id' => $city->id,
        ]);

        $this->uom = UnitOfMeasure::create([
            'name' => 'Bag',
            'code' => 'BAG',
            'symbol' => 'bag',
            'unit_category' => 'count',
        ]);

        $category = Category::create([
            'name' => 'Cement',
            'slug' => 'cement',
            'code' => 'CEM',
            'is_active' => true,
        ]);

        $subCategory = SubCategory::create([
            'category_id' => $category->id,
            'name' => 'OPC Cement',
            'slug' => 'opc-cement',
            'code' => 'OPC',
            'default_base_uom_id' => $this->uom->id,
            'is_active' => true,
        ]);

        $brand = Brand::create([
            'name' => 'UltraTech',
            'slug' => 'ultratech',
            'is_approved_master' => true,
        ]);

        $this->product = Product::create([
            'category_id' => $category->id,
            'sub_category_id' => $subCategory->id,
            'brand_id' => $brand->id,
            'base_uom_id' => $this->uom->id,
            'name' => 'UltraTech OPC 53',
            'slug' => 'ultratech-opc-53',
            'sku' => 'UT-OPC-53',
            'is_active' => true,
        ]);
    }

    protected function addCartItemForCustomer(float $totalPrice = 500.00): void
    {
        CartItem::create([
            'user_id' => $this->customer->id,
            'vendor_id' => $this->vendorProfile->id,
            'product_id' => $this->product->id,
            'uom_id' => $this->uom->id,
            'purchase_type' => 'package',
            'quantity' => 1,
            'conversion_factor' => 1,
            'base_quantity' => 1,
            'unit_price' => $totalPrice,
            'total_price' => $totalPrice,
        ]);
    }

    public function test_admin_can_view_and_update_checkout_rule(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.master.checkout-rules'))
            ->assertOk();

        $this->actingAs($this->admin)
            ->post(route('admin.master.checkout-rules.update'), [
                'platform_fee' => 49.00,
                'is_platform_fee_waived' => false,
                'waive_off_label' => 'Launch Offer',
            ])
            ->assertRedirect();

        $rule = CheckoutRule::current();
        $this->assertSame(49.00, (float) $rule->platform_fee);
        $this->assertFalse($rule->is_platform_fee_waived);
        $this->assertSame('Launch Offer', $rule->waive_off_label);
        $this->assertSame($this->admin->id, $rule->updated_by);
    }

    public function test_cart_and_checkout_summary_reflect_waived_and_active_platform_fee(): void
    {
        $this->addCartItemForCustomer(1000.00);
        Sanctum::actingAs($this->customer);

        // Configure waived-off platform fee
        CheckoutRule::current()->update([
            'platform_fee' => 50.00,
            'is_platform_fee_waived' => true,
            'waive_off_label' => 'Waived Off',
        ]);

        $this->getJson('/api/customer/cart')
            ->assertOk()
            ->assertJsonPath('data.payment_details.items_subtotal', 1000)
            ->assertJsonPath('data.payment_details.platform_fee', 50)
            ->assertJsonPath('data.payment_details.is_platform_fee_waived', true)
            ->assertJsonPath('data.payment_details.payable_platform_fee', 0)
            ->assertJsonPath('data.payment_details.platform_fee_label', 'Waived Off')
            ->assertJsonPath('data.payment_details.grand_total', 1000);

        // Turn off waive-off from admin
        CheckoutRule::current()->update([
            'is_platform_fee_waived' => false,
        ]);

        $this->getJson('/api/customer/checkout/summary')
            ->assertOk()
            ->assertJsonPath('data.payment_details.platform_fee', 50)
            ->assertJsonPath('data.payment_details.is_platform_fee_waived', false)
            ->assertJsonPath('data.payment_details.payable_platform_fee', 50)
            ->assertJsonPath('data.payment_details.grand_total', 1050);
    }

    public function test_checkout_requires_delivery_address_gps_and_mobile_while_alternate_mobile_is_optional(): void
    {
        config()->set('services.cashfree.app_id', 'cf_test_app_id');
        config()->set('services.cashfree.secret_key', 'cf_test_secret_key');
        config()->set('services.cashfree.base_url', 'https://sandbox.cashfree.com/pg');

        \Illuminate\Support\Facades\Http::fake([
            'https://sandbox.cashfree.com/pg/orders' => \Illuminate\Support\Facades\Http::response([
                'cf_order_id' => '123456',
                'payment_session_id' => 'session_test_123',
            ], 200),
        ]);

        $this->addCartItemForCustomer(750.00);
        Sanctum::actingAs($this->customer);

        // Missing address, lat, long
        $this->postJson('/api/customer/checkout')
            ->assertStatus(422)
            ->assertJsonPath('res', 'error')
            ->assertJsonPath('data.missing_fields', ['address', 'lat', 'long']);

        // Provide address + GPS (alternate_mobile omitted -> optional)
        $this->postJson('/api/customer/checkout', [
            'address' => 'Plot 42, Gomti Nagar, Lucknow',
            'lat' => 26.8467,
            'long' => 80.9462,
        ])
            ->assertOk()
            ->assertJsonPath('res', 'success')
            ->assertJsonPath('data.delivery_details.is_delivery_ready', true)
            ->assertJsonPath('data.delivery_details.mobile', '9777777777')
            ->assertJsonPath('data.delivery_details.alternate_mobile', null);

        // Provide optional alternate_mobile
        $this->postJson('/api/customer/checkout', [
            'alternate_mobile' => '9666666666',
        ])
            ->assertOk()
            ->assertJsonPath('data.delivery_details.alternate_mobile', '9666666666');

        $this->assertSame('9666666666', $this->customer->fresh()->alternate_mobile);
    }

    public function test_checkout_uses_selected_customer_address_for_summary_and_order_delivery(): void
    {
        config()->set('services.cashfree.app_id', 'cf_test_app_id');
        config()->set('services.cashfree.secret_key', 'cf_test_secret_key');
        config()->set('services.cashfree.base_url', 'https://sandbox.cashfree.com/pg');

        \Illuminate\Support\Facades\Http::fake([
            'https://sandbox.cashfree.com/pg/orders' => \Illuminate\Support\Facades\Http::response([
                'cf_order_id' => '123456',
                'payment_session_id' => 'session_test_selected_addr',
            ], 200),
        ]);

        $this->addCartItemForCustomer(500.00);
        Sanctum::actingAs($this->customer);

        $firstAddress = CustomerAddress::create([
            'customer_id' => $this->customer->id,
            'address' => 'A-10, Sector 12',
            'landmark' => 'Near City Mall',
            'pincode' => '226010',
            'state' => 'Uttar Pradesh',
            'city' => 'Lucknow',
            'lat' => 26.8500000,
            'long' => 80.9500000,
            'is_selected' => false,
        ]);

        $selectedAddress = CustomerAddress::create([
            'customer_id' => $this->customer->id,
            'address' => 'B-42, Gomti Nagar',
            'landmark' => 'Opp. Metro Station',
            'pincode' => '226010',
            'state' => 'Uttar Pradesh',
            'city' => 'Lucknow',
            'lat' => 26.8612345,
            'long' => 80.9912345,
            'is_selected' => true,
        ]);

        $expectedFormatted = 'B-42, Gomti Nagar, Opp. Metro Station, Lucknow, Uttar Pradesh - 226010';

        // Checkout summary reflects the selected address
        $this->getJson('/api/customer/checkout/summary')
            ->assertOk()
            ->assertJsonPath('data.delivery_details.selected_address_id', $selectedAddress->id)
            ->assertJsonPath('data.delivery_details.address', $expectedFormatted)
            ->assertJsonPath('data.delivery_details.is_delivery_ready', true);

        // Even if another address is sent in request, checkout keeps the selected address
        $response = $this->postJson('/api/customer/checkout', [
            'address' => 'Some Other Unselected Address',
            'lat' => 28.0000,
            'long' => 77.0000,
        ]);

        $response->assertOk()
            ->assertJsonPath('res', 'success')
            ->assertJsonPath('data.delivery_details.selected_address_id', $selectedAddress->id)
            ->assertJsonPath('data.delivery_details.address', $expectedFormatted)
            ->assertJsonPath('data.order.customer_address_id', $selectedAddress->id)
            ->assertJsonPath('data.order.delivery_address', $expectedFormatted);

        $this->assertDatabaseHas('orders', [
            'user_id' => $this->customer->id,
            'customer_address_id' => $selectedAddress->id,
            'delivery_address' => $expectedFormatted,
        ]);
        $this->assertNotSame($firstAddress->id, $response->json('data.order.customer_address_id'));
    }
}
