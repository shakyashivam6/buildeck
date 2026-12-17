<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductUomPrice;
use App\Models\SubCategory;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\VendorProduct;
use App\Models\VendorProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerHomescreenApiTest extends TestCase
{
    use RefreshDatabase;

    private Product $featuredProduct;

    private Product $regularProduct;

    private User $adminUser;

    private SubCategory $subCategory;

    private UnitOfMeasure $uom;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'vendor', 'guard_name' => 'web']);

        $this->adminUser = User::factory()->create([
            'mobile' => '9999999900',
            'role' => 'admin',
            'status' => 'approved',
        ]);

        $state = Location::create(['name' => 'Uttar Pradesh', 'parent_id' => 0, 'status' => 'active']);
        $city = Location::create(['name' => 'Lucknow', 'parent_id' => $state->id, 'status' => 'active']);

        $vendorUser = User::factory()->create([
            'mobile' => '9888888800',
            'role' => 'vendor',
            'status' => 'approved',
        ]);

        $vendorProfile = VendorProfile::create([
            'user_id' => $vendorUser->id,
            'vendor_name' => 'BuildMart Lucknow',
            'owner_name' => 'Ramesh',
            'shop_name' => 'BuildMart Shop',
            'contact_number' => '9888888800',
            'email' => 'buildmart@example.com',
            'state_id' => $state->id,
            'city_id' => $city->id,
            'address' => 'Gomti Nagar',
            'pincode' => '226010',
            'lat' => 26.8467,
            'long' => 80.9462,
            'supply_radius' => 50,
            'status' => 'approved',
        ]);

        $this->uom = UnitOfMeasure::create([
            'name' => 'Bag',
            'code' => 'BAG',
            'symbol' => 'bag',
            'unit_category' => 'count',
            'is_active' => true,
        ]);

        $category = Category::create([
            'name' => 'Cement & Concrete',
            'code' => 'CAT_CEM',
            'slug' => 'cement-concrete',
            'display_order' => 1,
            'is_active' => true,
        ]);

        $this->subCategory = SubCategory::create([
            'category_id' => $category->id,
            'default_base_uom_id' => $this->uom->id,
            'name' => 'PPC Cement',
            'code' => 'SUB_PPC',
            'slug' => 'ppc-cement',
            'display_order' => 1,
            'is_active' => true,
        ]);

        $brand = Brand::create([
            'name' => 'UltraTech',
            'slug' => 'ultratech',
            'is_approved_master' => true,
        ]);

        $this->featuredProduct = Product::create([
            'sub_category_id' => $this->subCategory->id,
            'brand_id' => $brand->id,
            'base_uom_id' => $this->uom->id,
            'name' => 'UltraTech PPC 50Kg',
            'slug' => 'ultratech-ppc-50kg',
            'sku' => 'ULT-PPC-50',
            'is_active' => true,
            'is_featured' => true,
            'badge_text' => 'Best Seller',
        ]);

        $this->regularProduct = Product::create([
            'sub_category_id' => $this->subCategory->id,
            'brand_id' => $brand->id,
            'base_uom_id' => $this->uom->id,
            'name' => 'UltraTech OPC 50Kg',
            'slug' => 'ultratech-opc-50kg',
            'sku' => 'ULT-OPC-50',
            'is_active' => true,
            'is_featured' => false,
            'badge_text' => null,
        ]);

        foreach ([$this->featuredProduct, $this->regularProduct] as $product) {
            $uomPrice = ProductUomPrice::create([
                'product_id' => $product->id,
                'uom_id' => $this->uom->id,
                'conversion_factor' => 1,
                'selling_price' => 380,
                'allow_loose_sale' => false,
                'min_order_qty' => 1,
                'step_qty' => 1,
                'is_default_selling_unit' => true,
            ]);

            VendorProduct::create([
                'vendor_id' => $vendorProfile->id,
                'product_id' => $product->id,
                'product_uom_price_id' => $uomPrice->id,
                'uom_id' => $this->uom->id,
                'amount' => 380,
                'mrp' => 420,
                'stock_qty' => 100,
                'is_available' => true,
            ]);
        }
    }

    public function test_catalog_returns_featured_fields_and_supports_featured_filter(): void
    {
        $allResponse = $this->getJson('/api/customer/catalog?lat=26.8467&long=80.9462');
        $allResponse->assertOk()
            ->assertJsonPath('res', 'success')
            ->assertJsonPath('data.total_items', 2)
            ->assertJsonFragment([
                'id' => $this->featuredProduct->id,
                'is_featured' => true,
                'badge_text' => 'Best Seller',
            ])
            ->assertJsonFragment([
                'id' => $this->regularProduct->id,
                'is_featured' => false,
                'badge_text' => null,
            ]);

        $featuredResponse = $this->getJson('/api/customer/catalog?lat=26.8467&long=80.9462&featured=1');
        $featuredResponse->assertOk()
            ->assertJsonPath('res', 'success')
            ->assertJsonPath('data.total_items', 1)
            ->assertJsonPath('data.items.0.id', $this->featuredProduct->id)
            ->assertJsonPath('data.items.0.is_featured', true)
            ->assertJsonPath('data.items.0.badge_text', 'Best Seller');
    }

    public function test_banners_endpoint_returns_active_banners_and_filters_by_placement(): void
    {
        $hero = Banner::create([
            'placement' => 'hero',
            'title' => 'Build Stronger With Builddeck',
            'subtitle' => 'Premium Construction Materials at Best Price',
            'cta_text' => 'Shop Now',
            'image' => 'https://cdn.buildeck.in/banners/hero-1.png',
            'action_type' => 'category',
            'action_target' => '1',
            'display_order' => 1,
            'is_active' => true,
        ]);

        $mid = Banner::create([
            'placement' => 'mid_banner',
            'title' => 'Quality Materials For a Stronger Tomorrow',
            'highlights' => ['Trusted Quality', 'Fast Delivery', 'Expert Support'],
            'action_type' => 'none',
            'display_order' => 2,
            'is_active' => true,
        ]);

        Banner::create([
            'placement' => 'hero',
            'title' => 'Inactive Banner',
            'action_type' => 'none',
            'display_order' => 3,
            'is_active' => false,
        ]);

        $this->getJson('/api/customer/banners')
            ->assertOk()
            ->assertJsonPath('res', 'success')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $hero->id)
            ->assertJsonPath('data.0.image_url', 'https://cdn.buildeck.in/banners/hero-1.png')
            ->assertJsonPath('data.1.id', $mid->id)
            ->assertJsonPath('data.1.highlights', ['Trusted Quality', 'Fast Delivery', 'Expert Support']);

        $this->getJson('/api/customer/banners?placement=mid_banner')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mid->id);
    }

    public function test_config_and_home_endpoints_return_homescreen_payload(): void
    {
        Banner::create([
            'placement' => 'hero',
            'title' => 'Hero Banner',
            'action_type' => 'none',
            'display_order' => 1,
            'is_active' => true,
        ]);

        $this->getJson('/api/customer/config')
            ->assertOk()
            ->assertJsonPath('res', 'success')
            ->assertJsonStructure([
                'data' => [
                    'support' => ['title', 'subtitle', 'phone', 'whatsapp', 'email'],
                ],
            ]);

        $this->getJson('/api/customer/home?lat=26.8467&long=80.9462')
            ->assertOk()
            ->assertJsonPath('res', 'success')
            ->assertJsonCount(1, 'data.banners')
            ->assertJsonCount(1, 'data.categories')
            ->assertJsonCount(1, 'data.featured_products')
            ->assertJsonPath('data.featured_products.0.id', $this->featuredProduct->id)
            ->assertJsonStructure([
                'data' => [
                    'customer_location' => ['lat', 'long'],
                    'banners',
                    'categories',
                    'featured_products',
                    'support' => ['title', 'subtitle', 'phone', 'whatsapp', 'email'],
                ],
            ]);
    }

    public function test_admin_can_create_product_with_featured_and_badge_text(): void
    {
        $this->actingAs($this->adminUser)
            ->post(route('admin.catalog.products.store'), [
                'name' => 'TMT Steel Bar 12mm',
                'sub_category_id' => $this->subCategory->id,
                'is_featured' => true,
                'badge_text' => 'Trending',
                'pricing_matrix' => [
                    [
                        'uom_id' => $this->uom->id,
                        'conversion_factor' => 1,
                        'selling_price' => 650,
                        'min_order_qty' => 1,
                        'step_qty' => 1,
                        'is_default_selling_unit' => true,
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', [
            'name' => 'TMT Steel Bar 12mm',
            'is_featured' => 1,
            'badge_text' => 'Trending',
        ]);
    }

    public function test_admin_can_manage_banners_and_support_settings_reflected_in_api(): void
    {
        Storage::fake('public');

        // 1. Admin creates a banner with uploaded image and highlights
        $image = UploadedFile::fake()->image('hero.png');

        $this->actingAs($this->adminUser)
            ->post(route('admin.master.banners.store'), [
                'placement' => 'hero',
                'title' => 'Build Stronger With Builddeck',
                'subtitle' => 'Best Prices',
                'cta_text' => 'Shop Now',
                'image' => $image,
                'highlights' => ['Trusted Quality', 'Fast Delivery'],
                'action_type' => 'category',
                'action_target' => '1',
                'display_order' => 1,
                'is_active' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $banner = Banner::firstOrFail();
        $this->assertNotNull($banner->image);
        Storage::disk('public')->assertExists($banner->image);

        // Toggle inactive -> excluded from public API
        $this->actingAs($this->adminUser)
            ->post(route('admin.master.banners.toggle-status', $banner->id))
            ->assertRedirect();

        $this->getJson('/api/customer/banners')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Toggle active again -> included in public API
        $this->actingAs($this->adminUser)
            ->post(route('admin.master.banners.toggle-status', $banner->id))
            ->assertRedirect();

        $this->getJson('/api/customer/banners')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Build Stronger With Builddeck')
            ->assertJsonPath('data.0.highlights', ['Trusted Quality', 'Fast Delivery']);

        // Delete banner -> removes stored image
        $storedPath = $banner->image;
        $this->actingAs($this->adminUser)
            ->delete(route('admin.master.banners.destroy', $banner->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('banners', ['id' => $banner->id]);
        Storage::disk('public')->assertMissing($storedPath);

        // 2. Admin updates support settings -> reflected in /api/customer/config and /api/customer/home
        $this->actingAs($this->adminUser)
            ->post(route('admin.master.support-settings.update'), [
                'title' => 'Need Assistance?',
                'subtitle' => 'Call or WhatsApp us 24x7',
                'phone' => '+919876543210',
                'whatsapp' => '+919876543210',
                'email' => 'care@buildeck.in',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->getJson('/api/customer/config')
            ->assertOk()
            ->assertJsonPath('data.support.title', 'Need Assistance?')
            ->assertJsonPath('data.support.phone', '+919876543210')
            ->assertJsonPath('data.support.email', 'care@buildeck.in');

        $this->getJson('/api/customer/home?lat=26.8467&long=80.9462')
            ->assertOk()
            ->assertJsonPath('data.support.title', 'Need Assistance?')
            ->assertJsonPath('data.support.whatsapp', '+919876543210');
    }
}
