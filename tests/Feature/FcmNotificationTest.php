<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\FcmPushNotification;
use App\Services\FcmService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FcmNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'vendor', 'guard_name' => 'web']);
    }

    public function test_vendor_can_register_and_remove_fcm_token(): void
    {
        $vendor = User::create([
            'name' => 'Test Vendor',
            'mobile' => '9876543210',
            'email' => 'vendor@example.com',
            'role' => 'vendor',
            'status' => 'approved',
            'password' => Hash::make('password'),
        ]);

        Sanctum::actingAs($vendor);

        $updateResponse = $this->postJson('/api/vendor/fcm-token', [
            'fcm_token' => 'vendor-device-token-abc',
        ]);

        $updateResponse->assertOk()
            ->assertJson([
                'auth_status' => true,
                'res' => 'success',
                'data' => [
                    'user_id' => $vendor->id,
                    'fcm_token_registered' => true,
                ],
            ]);

        $this->assertSame('vendor-device-token-abc', $vendor->fresh()->fcm_token);

        $deleteResponse = $this->postJson('/api/vendor/fcm-token/remove');

        $deleteResponse->assertOk()
            ->assertJson([
                'auth_status' => true,
                'res' => 'success',
                'data' => [
                    'user_id' => $vendor->id,
                    'fcm_token_registered' => false,
                ],
            ]);

        $this->assertNull($vendor->fresh()->fcm_token);
    }

    public function test_customer_can_register_and_remove_fcm_token(): void
    {
        $customer = User::create([
            'name' => 'Test Customer',
            'mobile' => '9876543211',
            'email' => 'customer@example.com',
            'role' => 'customer',
            'status' => 'approved',
            'password' => Hash::make('password'),
        ]);

        Sanctum::actingAs($customer);

        $response = $this->postJson('/api/customer/fcm-token', [
            'fcm_token' => 'customer-device-token-xyz',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.fcm_token_registered', true);

        $this->assertSame('customer-device-token-xyz', $customer->fresh()->fcm_token);

        $this->postJson('/api/customer/fcm-token/remove')->assertOk();
        $this->assertNull($customer->fresh()->fcm_token);
    }

    public function test_fcm_token_endpoint_requires_authentication_and_token_field(): void
    {
        $this->postJson('/api/customer/fcm-token', ['fcm_token' => 'abc'])
            ->assertUnauthorized();

        $customer = User::create([
            'name' => 'Test Customer 2',
            'mobile' => '9876543212',
            'email' => 'customer2@example.com',
            'role' => 'customer',
            'status' => 'approved',
            'password' => Hash::make('password'),
        ]);

        Sanctum::actingAs($customer);

        $this->postJson('/api/customer/fcm-token', [])
            ->assertStatus(422)
            ->assertJsonPath('res', 'error');
    }

    public function test_user_notify_dispatches_fcm_push_notification(): void
    {
        Cache::flush();

        $service = app(FcmService::class);
        if (!$service->isConfigured()) {
            $this->markTestSkipped('Firebase credentials file is not present.');
        }

        $projectId = $service->getProjectId();

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'ya29.feature-token',
                'expires_in' => 3600,
                'token_type' => 'Bearer',
            ], 200),
            "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send" => Http::response([
                'name' => "projects/{$projectId}/messages/0:999",
            ], 200),
        ]);

        $customer = User::create([
            'name' => 'Notifiable Customer',
            'mobile' => '9876543213',
            'email' => 'notify@example.com',
            'role' => 'customer',
            'status' => 'approved',
            'password' => Hash::make('password'),
            'fcm_token' => 'fcm-user-token-999',
        ]);

        $customer->notify(new FcmPushNotification(
            title: 'Stock Alert',
            body: 'Cement is back in stock.',
            data: ['product_id' => 5],
        ));

        Http::assertSent(function ($request) use ($projectId): bool {
            if ($request->url() !== "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send") {
                return false;
            }

            $payload = $request->data();

            return ($payload['message']['token'] ?? null) === 'fcm-user-token-999'
                && ($payload['message']['notification']['title'] ?? null) === 'Stock Alert'
                && ($payload['message']['data']['product_id'] ?? null) === '5';
        });
    }
}
