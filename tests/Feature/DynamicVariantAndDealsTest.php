<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\VendorProfile;
use Database\Seeders\DynamicVariantProductsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DynamicVariantAndDealsTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_and_customer_deals_and_dynamic_variant_selector_apis(): void
    {
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'vendor', 'guard_name' => 'web']);

        $vendorUser = User::factory()->create([
            'mobile' => '9876543210',
            'role' => 'vendor',
        ]);
        $vendor = VendorProfile::create([
            'user_id' => $vendorUser->id,
            'vendor_name' => 'Sharma Building Materials',
            'owner_name' => 'Ramesh Sharma',
            'email' => 'sharma@example.com',
            'mobile' => '9876543210',
            'address' => 'Bangalore',
            'lat' => 12.9716,
            'long' => 77.5946,
            'supply_radius' => 25,
            'delivery_eta_text' => '60 Mins',
            'status' => 'approved',
        ]);

        $this->seed(DynamicVariantProductsSeeder::class);

        $this->assertDatabaseHas('products', [
            'slug' => 'polycab-green-wire-hr-fr-lsh-lf',
        ]);

        // 1. Customer Home API: Deals Of The Week
        $homeResponse = $this->getJson('/api/customer/home?lat=12.9716&long=77.5946');
        $homeResponse->assertOk()
            ->assertJsonPath('res', 'success')
            ->assertJsonPath('data.deals_of_the_week.title', 'Deals Of The Week')
            ->assertJsonCount(5, 'data.deals_of_the_week.items');

        $firstDeal = $homeResponse->json('data.deals_of_the_week.items.0');
        $this->assertSame('Ultratech PPC Cement, 50 Kg Bag', $firstDeal['name']);
        $this->assertSame(9, $firstDeal['discount_percent']);
        $this->assertEquals(380.0, $firstDeal['bulk_discount_price']);
        $this->assertFalse($firstDeal['has_variants']);

        // 2. Customer Pricing Modal: 3-Attribute Wire
        $polycab = Product::where('slug', 'polycab-green-wire-hr-fr-lsh-lf')->firstOrFail();
        $modalResponse = $this->getJson("/api/customer/products/{$polycab->id}/pricing-modal?vendor_id={$vendor->id}");
        $modalResponse->assertOk()
            ->assertJsonPath('data.variant_selector.has_variants', true)
            ->assertJsonPath('data.variant_selector.option_attribute', 'Colour')
            ->assertJsonCount(2, 'data.variant_selector.filter_attributes')
            ->assertJsonPath('data.variant_selector.filter_attributes.0.name', 'Coil Size')
            ->assertJsonPath('data.variant_selector.filter_attributes.1.name', 'Wire Thickness')
            ->assertJsonCount(24, 'data.variant_selector.variants');

        // 2b. Customer Product Details API: Accordions (Highlights, Description, FAQs, Returns)
        $finolex = Product::where('slug', 'finolex-silver-fr-wire')->firstOrFail();
        $this->getJson("/api/customer/products/{$finolex->id}?lat=12.9716&long=77.5946")
            ->assertOk()
            ->assertJsonCount(4, 'data.product.accordions')
            ->assertJsonPath('data.product.accordions.0.title', 'Product Highlights')
            ->assertJsonPath('data.product.accordions.2.title', 'FAQs')
            ->assertJsonCount(5, 'data.product.faqs');

        // 3. Customer Pricing Modal: 1-Attribute Paint
        $paint = Product::where('slug', 'asian-paints-apex-ultima-protek-base-white')->firstOrFail();
        $paintModal = $this->getJson("/api/customer/products/{$paint->id}/pricing-modal?vendor_id={$vendor->id}");
        $paintModal->assertOk()
            ->assertJsonPath('data.variant_selector.has_variants', true)
            ->assertJsonPath('data.variant_selector.option_attribute', 'Pack Size')
            ->assertJsonCount(0, 'data.variant_selector.filter_attributes')
            ->assertJsonCount(4, 'data.variant_selector.variants');

        // 4. Vendor Mobile API: Catalog, Filter Options & My Inventory Filters
        Sanctum::actingAs($vendorUser);
        $this->getJson('/api/vendor/products/catalog')
            ->assertOk()
            ->assertJsonPath('res', 'success');

        $filterRes = $this->getJson('/api/vendor/products/filter-options?scope=inventory')
            ->assertOk()
            ->assertJsonPath('res', 'success');
        $firstCatId = $filterRes->json('data.categories.0.id');
        $firstSubCatId = $filterRes->json('data.categories.0.sub_categories.0.id');

        $invRes = $this->getJson("/api/vendor/products/my-inventory?category_id={$firstCatId}&sub_category_id={$firstSubCatId}")
            ->assertOk()
            ->assertJsonPath('res', 'success');

        $vendorProductId = $invRes->json('data.data.0.vendor_product_id');
        $this->postJson("/api/vendor/products/{$vendorProductId}/remove")
            ->assertOk()
            ->assertJsonPath('res', 'success')
            ->assertJsonPath('data.vendor_product_id', $vendorProductId);

        // 5. Customer Wallet API & Config/Profile
        $customerRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);
        $customerUser = User::factory()->create([
            'mobile' => '9876543211',
            'role' => 'customer',
        ]);
        Sanctum::actingAs($customerUser);

        $this->getJson('/api/customer/wallet')
            ->assertOk()
            ->assertJsonPath('data.wallet_balance', 0)
            ->assertJsonPath('data.is_wallet_enabled', false);

        $this->getJson('/api/customer/profile')
            ->assertOk()
            ->assertJsonPath('data.user.wallet.is_enabled', false);
    }
}
