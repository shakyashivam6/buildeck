<?php

namespace Tests\Feature\Api;

use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerAddressTest extends TestCase
{
    use RefreshDatabase;

    private int $mobileCounter = 9000000000;

    private function createCustomer(): User
    {
        Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);
        $this->mobileCounter++;

        return User::factory()->create([
            'mobile' => (string) $this->mobileCounter,
            'role' => 'customer',
            'status' => 'approved',
        ]);
    }

    public function test_unauthenticated_requests_return_401(): void
    {
        $this->getJson('/api/customer/addresses')
            ->assertStatus(401)
            ->assertJson([
                'auth_status' => false,
                'res' => 'error',
                'msg' => 'Unauthenticated or session expired. Please login again.',
                'token_type' => 'Bearer',
                'data' => [],
            ]);

        $this->postJson('/api/customer/addresses', [])
            ->assertStatus(401);

        $this->postJson('/api/customer/addresses/1/select')
            ->assertStatus(401);
    }

    public function test_customer_gets_empty_state_when_no_addresses_exist(): void
    {
        $customer = $this->createCustomer();
        Sanctum::actingAs($customer);

        $this->getJson('/api/customer/addresses')
            ->assertStatus(200)
            ->assertJson([
                'auth_status' => true,
                'res' => 'success',
                'msg' => 'Addresses fetched successfully.',
                'token_type' => 'Bearer',
                'data' => [
                    'selected_address_id' => null,
                    'selected_address' => null,
                    'addresses' => [],
                ],
            ]);
    }

    public function test_adding_address_validates_required_fields_and_returns_422(): void
    {
        $customer = $this->createCustomer();
        Sanctum::actingAs($customer);

        $this->postJson('/api/customer/addresses', [
            'address' => 'Plot 42, Sector 18',
            'state' => 'Delhi',
            'city' => 'New Delhi',
            'lat' => 28.5921,
            'long' => 77.0460,
        ])
            ->assertStatus(422)
            ->assertJson([
                'auth_status' => true,
                'res' => 'error',
                'token_type' => 'Bearer',
            ])
            ->assertJsonStructure([
                'data' => [
                    'errors' => ['pincode'],
                ],
            ]);
    }

    public function test_adding_new_address_auto_selects_it_and_unselects_previous_addresses(): void
    {
        $customer = $this->createCustomer();
        Sanctum::actingAs($customer);

        $firstResponse = $this->postJson('/api/customer/addresses', [
            'address' => 'B-204, Green Park',
            'landmark' => 'Near Metro Gate 2',
            'pincode' => '110016',
            'state' => 'Delhi',
            'city' => 'New Delhi',
            'lat' => 28.5584,
            'long' => 77.2029,
        ]);

        $firstResponse->assertStatus(201)
            ->assertJson([
                'auth_status' => true,
                'res' => 'success',
                'msg' => 'Address added successfully.',
                'token_type' => 'Bearer',
                'data' => [
                    'customer_id' => $customer->id,
                    'address' => 'B-204, Green Park',
                    'pincode' => '110016',
                    'is_selected' => true,
                ],
            ]);

        $firstId = $firstResponse->json('data.id');

        $secondResponse = $this->postJson('/api/customer/addresses', [
            'address' => 'Plot 42, Sector 18',
            'landmark' => 'Opposite City Mall',
            'pincode' => '110075',
            'state' => 'Delhi',
            'city' => 'New Delhi',
            'lat' => 28.5921,
            'long' => 77.0460,
        ]);

        $secondResponse->assertStatus(201)
            ->assertJsonPath('data.is_selected', true);

        $secondId = $secondResponse->json('data.id');

        $this->assertDatabaseHas('customer_addresses', [
            'id' => $firstId,
            'is_selected' => false,
        ]);
        $this->assertDatabaseHas('customer_addresses', [
            'id' => $secondId,
            'is_selected' => true,
        ]);

        $listResponse = $this->getJson('/api/customer/addresses')->assertStatus(200);
        $listResponse->assertJsonPath('data.selected_address_id', $secondId);
        $listResponse->assertJsonPath('data.selected_address.id', $secondId);

        $addresses = $listResponse->json('data.addresses');
        $this->assertCount(2, $addresses);
        $this->assertSame($secondId, $addresses[0]['id']);
        $this->assertSame($firstId, $addresses[1]['id']);
    }

    public function test_selecting_existing_address_updates_active_address(): void
    {
        $customer = $this->createCustomer();
        Sanctum::actingAs($customer);

        $first = CustomerAddress::create([
            'customer_id' => $customer->id,
            'address' => 'B-204, Green Park',
            'landmark' => 'Near Metro Gate 2',
            'pincode' => '110016',
            'state' => 'Delhi',
            'city' => 'New Delhi',
            'lat' => 28.5584,
            'long' => 77.2029,
            'is_selected' => false,
        ]);

        $second = CustomerAddress::create([
            'customer_id' => $customer->id,
            'address' => 'Plot 42, Sector 18',
            'landmark' => 'Opposite City Mall',
            'pincode' => '110075',
            'state' => 'Delhi',
            'city' => 'New Delhi',
            'lat' => 28.5921,
            'long' => 77.0460,
            'is_selected' => true,
        ]);

        $this->postJson("/api/customer/addresses/{$first->id}/select")
            ->assertStatus(200)
            ->assertJson([
                'auth_status' => true,
                'res' => 'success',
                'msg' => 'Address selected successfully.',
                'token_type' => 'Bearer',
                'data' => [
                    'selected_address_id' => $first->id,
                    'selected_address' => [
                        'id' => $first->id,
                        'is_selected' => true,
                    ],
                ],
            ]);

        $this->assertDatabaseHas('customer_addresses', [
            'id' => $first->id,
            'is_selected' => true,
        ]);
        $this->assertDatabaseHas('customer_addresses', [
            'id' => $second->id,
            'is_selected' => false,
        ]);
    }

    public function test_customer_cannot_select_or_view_another_customers_address(): void
    {
        $customer = $this->createCustomer();
        $otherCustomer = $this->createCustomer();

        $otherAddress = CustomerAddress::create([
            'customer_id' => $otherCustomer->id,
            'address' => 'Other Customer Street',
            'landmark' => null,
            'pincode' => '400001',
            'state' => 'Maharashtra',
            'city' => 'Mumbai',
            'lat' => 19.0760,
            'long' => 72.8777,
            'is_selected' => true,
        ]);

        Sanctum::actingAs($customer);

        $this->getJson('/api/customer/addresses')
            ->assertStatus(200)
            ->assertJsonPath('data.addresses', []);

        $this->postJson("/api/customer/addresses/{$otherAddress->id}/select")
            ->assertStatus(404)
            ->assertJson([
                'auth_status' => true,
                'res' => 'error',
                'msg' => 'Address not found.',
                'token_type' => 'Bearer',
                'data' => null,
            ]);

        $this->postJson('/api/customer/addresses/999999/select')
            ->assertStatus(404);
    }
}
