<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Location;
use App\Models\Product;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\VendorProfile;
use App\Models\VendorProduct;
use App\Models\VendorStockLedger;
use Database\Seeders\ProductMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VendorProductStockManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $vendorUser;
    protected VendorProfile $vendorProfile;
    protected User $customerUser;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductMasterSeeder::class);

        Role::firstOrCreate(['name' => 'vendor', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);

        // Create locations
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

        // Create Vendor User & Approved Vendor Profile
        $this->vendorUser = User::factory()->create([
            'mobile' => '9876543210',
            'role' => 'vendor',
            'status' => 'approved',
        ]);
        $this->vendorProfile = VendorProfile::create([
            'user_id' => $this->vendorUser->id,
            'vendor_name' => 'Shree Ram Building Materials',
            'owner_name' => 'Ram Kumar',
            'email' => $this->vendorUser->email,
            'mobile' => '9876543210',
            'address' => 'Gomti Nagar, Lucknow',
            'state_id' => $state->id,
            'city_id' => $city->id,
            'status' => 'approved',
        ]);

        // Create Customer User
        $this->customerUser = User::factory()->create([
            'mobile' => '9876543211',
            'role' => 'customer',
            'status' => 'approved',
        ]);

        // Get an existing seeded Product (e.g. UltraTech Super Cement)
        $this->product = Product::firstOrFail();
    }

    public function test_vendor_can_browse_master_catalog(): void
    {
        Sanctum::actingAs($this->vendorUser);

        $response = $this->getJson('/api/vendor/products/catalog');

        $response->assertStatus(200)
            ->assertJsonPath('res', 'success')
            ->assertJsonStructure([
                'auth_status',
                'res',
                'msg',
                'data' => [
                    'data' => [
                        '*' => [
                            'id',
                            'name',
                            'sku',
                            'category',
                            'sub_category',
                            'base_uom',
                            'is_already_added',
                        ],
                    ],
                ],
            ]);
    }

    public function test_vendor_can_add_product_with_multiple_same_uom_variants_and_mrp(): void
    {
        Sanctum::actingAs($this->vendorUser);

        $uom = $this->product->baseUom;

        $response = $this->postJson('/api/vendor/products/add-to-inventory', [
            'product_id' => $this->product->id,
            'is_available' => true,
            'pricing_matrix' => [
                [
                    'uom_id' => $uom->id,
                    'variant_label' => '1 Kg Pack',
                    'conversion_factor' => 1,
                    'selling_price' => 45.00,
                    'mrp' => 50.00,
                    'allow_loose_sale' => false,
                    'is_default_selling_unit' => true,
                    'is_active' => true,
                ],
                [
                    'uom_id' => $uom->id,
                    'variant_label' => '5 Kg Pack',
                    'conversion_factor' => 5,
                    'selling_price' => 210.00,
                    'mrp' => 240.00,
                    'allow_loose_sale' => false,
                    'is_default_selling_unit' => false,
                    'is_active' => true,
                ],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('res', 'success')
            ->assertJsonPath('data.amount', 45)
            ->assertJsonPath('data.mrp', 50)
            ->assertJsonPath('data.variants_count', 2);

        $this->assertDatabaseHas('vendor_products', [
            'vendor_id' => $this->vendorProfile->id,
            'product_id' => $this->product->id,
            'amount' => 45.00,
            'mrp' => 50.00,
            'is_available' => true,
        ]);

        $this->assertDatabaseHas('vendor_product_uoms', [
            'variant_label' => '1 Kg Pack',
            'selling_price' => 45.00,
        ]);

        $this->assertDatabaseHas('vendor_product_uoms', [
            'variant_label' => '5 Kg Pack',
            'selling_price' => 210.00,
        ]);
    }

    public function test_vendor_can_update_amount_mrp_and_availability(): void
    {
        Sanctum::actingAs($this->vendorUser);

        $vendorProduct = VendorProduct::create([
            'vendor_id' => $this->vendorProfile->id,
            'product_id' => $this->product->id,
            'stock' => 0,
            'amount' => 380.00,
            'is_available' => true,
        ]);

        $response = $this->postJson("/api/vendor/products/{$vendorProduct->id}/update", [
            'amount' => 395.00,
            'mrp' => 420.00,
            'is_available' => false,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('res', 'success')
            ->assertJsonPath('data.amount', 395)
            ->assertJsonPath('data.mrp', 420)
            ->assertJsonPath('data.is_available', false);
    }

    public function test_customer_can_fetch_multi_uom_pricing_modal_options(): void
    {
        // Vendor adds product with 50 Bags stock (50 * 50kg = 2500 kg base stock if base is kg, or 50 bags)
        $vendorProduct = VendorProduct::create([
            'vendor_id' => $this->vendorProfile->id,
            'product_id' => $this->product->id,
            'stock' => 50.0,
            'amount' => 380.00,
            'is_available' => true,
        ]);

        $response = $this->getJson("/api/customer/products/{$this->product->id}/pricing-modal?vendor_id={$this->vendorProfile->id}");

        $response->assertStatus(200)
            ->assertJsonPath('res', 'success')
            ->assertJsonPath('data.vendor.id', $this->vendorProfile->id)
            ->assertJsonStructure([
                'data' => [
                    'product_id',
                    'product_name',
                    'vendor' => ['id', 'vendor_name', 'is_available'],
                    'options' => [
                        '*' => [
                            'type',
                            'label',
                            'uom_id',
                            'uom_name',
                            'conversion_factor',
                            'selling_price',
                        ],
                    ],
                ],
            ]);
    }

    public function test_customer_can_add_item_to_cart_without_stock_quantity_limit(): void
    {
        Sanctum::actingAs($this->customerUser);

        VendorProduct::create([
            'vendor_id' => $this->vendorProfile->id,
            'product_id' => $this->product->id,
            'stock' => 0,
            'amount' => 380.00,
            'is_available' => true,
        ]);

        $uom = $this->product->baseUom;

        // 1. Successful add to cart even when stock column is 0 (controlled by is_available)
        $response = $this->postJson('/api/customer/cart/add', [
            'vendor_id' => $this->vendorProfile->id,
            'product_id' => $this->product->id,
            'uom_id' => $uom->id,
            'purchase_type' => 'package',
            'quantity' => 50.0,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('res', 'success')
            ->assertJsonPath('data.quantity', 50)
            ->assertJsonPath('data.unit_price', 380)
            ->assertJsonPath('data.total_price', 19000);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $this->customerUser->id,
            'vendor_id' => $this->vendorProfile->id,
            'product_id' => $this->product->id,
            'quantity' => 50.0,
            'total_price' => 19000.00,
        ]);
    }

    public function test_customer_can_view_and_delete_cart_items(): void
    {
        Sanctum::actingAs($this->customerUser);

        $uom = $this->product->baseUom;

        $cartItem = CartItem::create([
            'user_id' => $this->customerUser->id,
            'vendor_id' => $this->vendorProfile->id,
            'product_id' => $this->product->id,
            'uom_id' => $uom->id,
            'purchase_type' => 'package',
            'quantity' => 3.0,
            'conversion_factor' => 1.0,
            'base_quantity' => 3.0,
            'unit_price' => 380.00,
            'total_price' => 1140.00,
        ]);

        // Fetch Cart
        $getResponse = $this->getJson('/api/customer/cart');
        $getResponse->assertStatus(200)
            ->assertJsonPath('data.total_items_count', 1)
            ->assertJsonPath('data.total_cart_amount', 1140);

        // Delete from cart
        $deleteResponse = $this->postJson("/api/customer/cart/{$cartItem->id}/remove");
        $deleteResponse->assertStatus(200)
            ->assertJsonPath('res', 'success');

        $this->assertDatabaseMissing('cart_items', [
            'id' => $cartItem->id,
        ]);
    }

    public function test_unauthenticated_api_request_always_returns_json_401_even_with_html_accept_header(): void
    {
        // Calling protected endpoint with Accept: text/html header
        $response = $this->withHeaders(['Accept' => 'text/html'])
            ->get('/api/vendor/products/my-inventory');

        $response->assertStatus(401)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('auth_status', false)
            ->assertJsonPath('res', 'error')
            ->assertJsonPath('msg', 'Unauthenticated or session expired. Please login again.');
    }

    public function test_non_existent_api_endpoint_always_returns_json_404_even_with_html_accept_header(): void
    {
        $response = $this->withHeaders(['Accept' => 'text/html'])
            ->get('/api/vendor/unknown-endpoint-slug');

        $response->assertStatus(404)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('auth_status', true)
            ->assertJsonPath('res', 'error')
            ->assertJsonPath('msg', 'The requested API endpoint or resource was not found.');
    }

    public function test_post_request_validation_error_returns_clean_422_json_via_form_request(): void
    {
        Sanctum::actingAs($this->vendorUser);

        // Send invalid data without Accept header
        $response = $this->withHeaders(['Accept' => '*/*'])
            ->post('/api/vendor/products/add-to-inventory', [
                // Missing product_id, stock, amount
            ]);

        $response->assertStatus(422)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('auth_status', true)
            ->assertJsonPath('res', 'error')
            ->assertJsonStructure([
                'auth_status',
                'res',
                'msg',
                'token_type',
                'data' => ['product_id', 'amount'],
            ]);
    }

    public function test_customer_receives_multi_vendor_delivery_warning_with_previous_vendor_shop_link(): void
    {
        Sanctum::actingAs($this->customerUser);

        $secondVendorUser = User::factory()->create([
            'mobile' => '9876500001',
            'role' => 'vendor',
            'status' => 'approved',
        ]);
        $secondVendor = VendorProfile::create([
            'user_id' => $secondVendorUser->id,
            'vendor_name' => 'Second Hardware Store',
            'owner_name' => 'Suresh',
            'email' => $secondVendorUser->email,
            'mobile' => '9876500001',
            'address' => 'Alambagh, Lucknow',
            'state_id' => $this->vendorProfile->state_id,
            'city_id' => $this->vendorProfile->city_id,
            'status' => 'approved',
        ]);

        VendorProduct::create([
            'vendor_id' => $this->vendorProfile->id,
            'product_id' => $this->product->id,
            'stock' => 0,
            'amount' => 380.00,
            'is_available' => true,
        ]);

        VendorProduct::create([
            'vendor_id' => $secondVendor->id,
            'product_id' => $this->product->id,
            'stock' => 0,
            'amount' => 390.00,
            'is_available' => true,
        ]);

        $uom = $this->product->baseUom;

        // 1. Add from first vendor -> no multi-vendor warning
        $firstRes = $this->postJson('/api/customer/cart/add', [
            'vendor_id' => $this->vendorProfile->id,
            'product_id' => $this->product->id,
            'uom_id' => $uom->id,
            'purchase_type' => 'package',
            'quantity' => 1,
        ]);

        $firstRes->assertStatus(201)
            ->assertJsonPath('data.multi_vendor_warning', null);

        // 2. Add from second vendor -> multi-vendor warning with link to previous vendor shop
        $secondRes = $this->postJson('/api/customer/cart/add', [
            'vendor_id' => $secondVendor->id,
            'product_id' => $this->product->id,
            'uom_id' => $uom->id,
            'purchase_type' => 'package',
            'quantity' => 1,
        ]);

        $secondRes->assertStatus(201)
            ->assertJsonPath('data.multi_vendor_warning.has_multiple_vendors', true)
            ->assertJsonPath('data.multi_vendor_warning.vendor_count', 2)
            ->assertJsonPath('data.multi_vendor_warning.previous_vendor.vendor_id', $this->vendorProfile->id)
            ->assertJsonPath('data.multi_vendor_warning.previous_vendor.shop_api_url', "/api/customer/vendors/{$this->vendorProfile->id}/shop");

        // 3. Get cart also includes the warning
        $cartRes = $this->getJson('/api/customer/cart');
        $cartRes->assertStatus(200)
            ->assertJsonPath('data.multi_vendor_warning.has_multiple_vendors', true)
            ->assertJsonPath('data.multi_vendor_warning.vendor_count', 2);
    }
}
