<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CustomerAddressController extends Controller
{
    /**
     * List all saved addresses for the authenticated customer.
     */
    public function index(Request $request): JsonResponse
    {
        $customerId = $request->user()->id;

        $addresses = CustomerAddress::query()
            ->where('customer_id', $customerId)
            ->orderByDesc('is_selected')
            ->orderByDesc('id')
            ->get();

        $selectedAddress = $addresses->firstWhere('is_selected', true);

        return $this->successResponse('Addresses fetched successfully.', [
            'selected_address_id' => $selectedAddress?->id,
            'selected_address' => $selectedAddress,
            'addresses' => $addresses,
        ]);
    }

    /**
     * Store a new delivery address and auto-select it by default.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'address' => ['required', 'string', 'max:500'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'pincode' => ['required', 'string', 'max:10'],
            'state' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'long' => ['required', 'numeric', 'between:-180,180'],
            'is_selected' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->errorResponse($validator->errors()->first(), 422, [
                'errors' => $validator->errors(),
            ]);
        }

        $validated = $validator->validated();
        $customerId = $request->user()->id;

        $address = DB::transaction(function () use ($validated, $customerId): CustomerAddress {
            $hasExistingAddresses = CustomerAddress::query()
                ->where('customer_id', $customerId)
                ->exists();

            $shouldSelect = ! $hasExistingAddresses
                ? true
                : (bool) ($validated['is_selected'] ?? true);

            if ($shouldSelect) {
                CustomerAddress::query()
                    ->where('customer_id', $customerId)
                    ->where('is_selected', true)
                    ->update(['is_selected' => false]);
            }

            return CustomerAddress::create([
                'customer_id' => $customerId,
                'address' => $validated['address'],
                'landmark' => $validated['landmark'] ?? null,
                'pincode' => $validated['pincode'],
                'state' => $validated['state'],
                'city' => $validated['city'],
                'lat' => $validated['lat'],
                'long' => $validated['long'],
                'is_selected' => $shouldSelect,
            ]);
        });

        return $this->successResponse('Address added successfully.', $address, 201);
    }

    /**
     * Mark an existing saved address as the active delivery address.
     */
    public function select(Request $request, int $id): JsonResponse
    {
        $customerId = $request->user()->id;

        $address = CustomerAddress::query()
            ->where('id', $id)
            ->where('customer_id', $customerId)
            ->first();

        if (! $address) {
            return $this->errorResponse('Address not found.', 404, null);
        }

        DB::transaction(function () use ($customerId, $address): void {
            CustomerAddress::query()
                ->where('customer_id', $customerId)
                ->where('id', '!=', $address->id)
                ->where('is_selected', true)
                ->update(['is_selected' => false]);

            $address->update(['is_selected' => true]);
        });

        $address->refresh();

        return $this->successResponse('Address selected successfully.', [
            'selected_address_id' => $address->id,
            'selected_address' => $address,
        ]);
    }

    /**
     * Standard JSON success response helper.
     */
    protected function successResponse(string $message, mixed $data = null, int $statusCode = 200): JsonResponse
    {
        return response()->json([
            'auth_status' => true,
            'res' => 'success',
            'msg' => $message,
            'token_type' => 'Bearer',
            'data' => $data,
        ], $statusCode);
    }

    /**
     * Standard JSON error response helper.
     */
    protected function errorResponse(string $message, int $statusCode = 422, mixed $data = null): JsonResponse
    {
        return response()->json([
            'auth_status' => true,
            'res' => 'error',
            'msg' => $message,
            'token_type' => 'Bearer',
            'data' => $data,
        ], $statusCode);
    }
}