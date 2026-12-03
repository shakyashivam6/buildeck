<?php

namespace Tests\Feature;

use App\Events\OrderPaid;
use App\Listeners\SendOrderPaidNotifications;
use App\Models\Brand;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\CheckoutRule;
use App\Models\Location;
use App\Models\Order;
use App\Models\Product;
use App\Models\SubCategory;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\VendorProfile;
use App\Notifications\OrderPlacedCustomerNotification;
use App\Notifications\OrderReceivedVendorNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CashfreeCheckoutRedirectTest extends TestCase
{
    use RefreshDatabase;

    protected User $vendorUser;
    protected VendorProfile $vendorProfile;
    protected User $customer;
    protected Product $product;
    protected UnitOfMeasure $uom;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'vendor', 'guard_name' => 'web']);

        config()->set('services.cashfree.env', 'sandbox');
        config()->set('services.cashfree.app_id', 'cf_test_app_id');
        config()->set('services.cashfree.secret_key', 'cf_test_secret_key');
        config()->set('services.cashfree.webhook_secret', 'cf_test_secret_key');
        config()->set('services.cashfree.api_version', '2023-08-01');
        config()->set('services.cashfree.base_url', 'https://sandbox.cashfree.com/pg');

        $state = Location::create(['name' => 'Uttar Pradesh', 'parent_id' => 0, 'status' => 'active']);
        $city = Location::create(['name' => 'Lucknow', 'parent_id' => $state->id, 'status' => 'active']);

        $this->vendorUser = User::create([
            'name' => 'Vendor Owner',
            'mobile' => '9888888888',
            'email' => 'vendor-cf@buildeck.test',
            'role' => 'vendor',
            'status' => 'approved',
            'password' => Hash::make('password'),
            'fcm_token' => 'vendor-fcm-token-123',
        ]);

        $this->vendorProfile = VendorProfile::create([
            'user_id' => $this->vendorUser->id,
            'vendor_name' => 'Sharma Cement Mart',
            'owner_name' => 'R. Sharma',
            'mobile' => '9888888888',
            'email' => 'vendor-cf@buildeck.test',
            'state_id' => $state->id,
            'city_id' => $city->id,
            'basic_delivery_charge' => 120.00,
            'status' => 'approved',
        ]);

        $this->customer = User::create([
            'name' => 'Customer User',
            'mobile' => '9777777777',
            'email' => 'customer-cf@buildeck.test',
            'role' => 'customer',
            'status' => 'approved',
            'password' => Hash::make('password'),
            'state_id' => $state->id,
            'city_id' => $city->id,
            'address' => 'Plot 42, Gomti Nagar',
            'lat' => 26.8467,
            'long' => 80.9462,
            'fcm_token' => 'customer-fcm-token-456',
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

        CartItem::create([
            'user_id' => $this->customer->id,
            'vendor_id' => $this->vendorProfile->id,
            'product_id' => $this->product->id,
            'uom_id' => $this->uom->id,
            'purchase_type' => 'package',
            'quantity' => 2,
            'conversion_factor' => 1,
            'base_quantity' => 2,
            'unit_price' => 400.00,
            'total_price' => 800.00,
        ]);
    }

    public function test_vendor_can_update_basic_delivery_charge_and_checkout_creates_cashfree_redirect(): void
    {
        Sanctum::actingAs($this->vendorUser);

        $this->postJson('/api/vendor/profile', [
            'basic_delivery_charge' => 150.00,
        ])->assertOk();

        $this->assertSame(150.0, (float) $this->vendorProfile->fresh()->basic_delivery_charge);

        CheckoutRule::current()->update([
            'platform_fee' => 25.00,
            'is_platform_fee_waived' => true,
            'waive_off_label' => 'Waived Off',
        ]);

        Http::fake([
            'https://sandbox.cashfree.com/pg/orders' => Http::response([
                'cf_order_id' => '99887766',
                'order_id' => 'ORD-TEST',
                'payment_session_id' => 'session_abc123',
                'payments' => [
                    'url' => 'https://sandbox.cashfree.com/pg/view/sessions/checkout/session_abc123',
                ],
            ], 200),
        ]);

        Sanctum::actingAs($this->customer);

        $response = $this->postJson('/api/customer/checkout', [
            'alternate_mobile' => '9666666666',
        ]);

        $response->assertOk()
            ->assertJsonPath('res', 'success')
            ->assertJsonPath('data.payment_details.items_subtotal', 800)
            ->assertJsonPath('data.payment_details.delivery_charge_total', 150)
            ->assertJsonPath('data.payment_details.payable_platform_fee', 0)
            ->assertJsonPath('data.payment_details.grand_total', 950)
            ->assertJsonPath('data.cashfree.cf_order_id', '99887766')
            ->assertJsonPath('data.cashfree.payment_session_id', 'session_abc123')
            ->assertJsonPath('data.cashfree.environment', 'SANDBOX')
            ->assertJsonPath('data.cashfree.redirect_url', 'https://sandbox.cashfree.com/pg/view/sessions/checkout/session_abc123');

        $orderNumber = $response->json('data.order.order_number');
        $this->assertDatabaseHas('orders', [
            'order_number' => $orderNumber,
            'grand_total' => 950.00,
            'delivery_charge_total' => 150.00,
            'payment_status' => 'pending',
        ]);
        $this->assertDatabaseHas('payment_transactions', [
            'cf_order_id' => '99887766',
            'payment_session_id' => 'session_abc123',
            'status' => 'pending',
        ]);
    }

    public function test_cashfree_callback_marks_order_paid_clears_cart_and_dispatches_queued_notifications(): void
    {
        Http::fake([
            'https://sandbox.cashfree.com/pg/orders' => Http::response([
                'cf_order_id' => '11223344',
                'payment_session_id' => 'session_xyz789',
            ], 200),
            'https://sandbox.cashfree.com/pg/orders/*' => Http::response([
                'cf_order_id' => '11223344',
                'order_status' => 'PAID',
            ], 200),
        ]);

        Sanctum::actingAs($this->customer);
        $checkoutResponse = $this->postJson('/api/customer/checkout')->assertOk();
        $orderNumber = $checkoutResponse->json('data.order.order_number');

        Notification::fake();
        Event::fake([OrderPaid::class]);

        $callbackResponse = $this->getJson("/api/customer/payments/cashfree/callback?order_id={$orderNumber}");
        $callbackResponse->assertOk()
            ->assertJsonPath('res', 'success')
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.order_status', 'confirmed');

        Event::assertDispatched(OrderPaid::class, function (OrderPaid $event) use ($orderNumber): bool {
            return $event->order->order_number === $orderNumber;
        });

        $this->assertSame(0, CartItem::where('user_id', $this->customer->id)->count());

        // Execute the queued listener directly to verify both Customer and Vendor notifications
        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        (new SendOrderPaidNotifications())->handle(new OrderPaid($order));

        Notification::assertSentTo($this->customer, OrderPlacedCustomerNotification::class);
        Notification::assertSentTo($this->vendorUser, OrderReceivedVendorNotification::class);
    }

    public function test_in_app_notification_bell_endpoints_work_for_customer_and_vendor(): void
    {
        $order = Order::create([
            'order_number' => 'ORD-BELL-1001',
            'user_id' => $this->customer->id,
            'items_subtotal' => 800,
            'delivery_charge_total' => 120,
            'platform_fee' => 25,
            'is_platform_fee_waived' => true,
            'payable_platform_fee' => 0,
            'grand_total' => 920,
            'delivery_address' => 'Plot 42, Gomti Nagar',
            'delivery_lat' => 26.8467,
            'delivery_long' => 80.9462,
            'delivery_mobile' => '9777777777',
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
            'paid_at' => now(),
        ]);

        $order->items()->create([
            'vendor_id' => $this->vendorProfile->id,
            'product_id' => $this->product->id,
            'uom_id' => $this->uom->id,
            'purchase_type' => 'package',
            'quantity' => 2,
            'unit_price' => 400,
            'total_price' => 800,
            'vendor_delivery_charge' => 120,
        ]);

        // Prevent real HTTP calls from FcmChannel since FcmService checks credentials
        Http::fake();

        (new SendOrderPaidNotifications())->handle(new OrderPaid($order));

        Sanctum::actingAs($this->customer);
        $customerBell = $this->getJson('/api/customer/notifications')->assertOk();
        $customerBell->assertJsonPath('data.unread_count', 1);
        $notificationId = $customerBell->json('data.notifications.data.0.id');

        $this->postJson("/api/customer/notifications/{$notificationId}/read")
            ->assertOk()
            ->assertJsonPath('data.unread_count', 0);

        Sanctum::actingAs($this->vendorUser);
        $vendorBell = $this->getJson('/api/vendor/notifications')->assertOk();
        $vendorBell->assertJsonPath('data.unread_count', 1)
            ->assertJsonPath('data.notifications.data.0.type', 'vendor_new_order');

        $this->postJson('/api/vendor/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 0);
    }
}
