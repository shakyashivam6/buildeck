<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomerProfile;
use App\Models\CustomerWalletTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerWalletController extends Controller
{
    /**
     * Get authenticated customer's wallet balance, status, and transaction history.
     *
     * GET /api/customer/wallet
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = CustomerProfile::firstOrCreate(
            ['user_id' => $user->id],
            ['wallet_balance' => 0.00, 'is_wallet_enabled' => false]
        );

        $perPage = min(max($request->integer('per_page', 20), 1), 100);
        $transactions = CustomerWalletTransaction::where('user_id', $user->id)
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'auth_status' => true,
            'res' => 'success',
            'msg' => 'Wallet details fetched successfully.',
            'token_type' => 'Bearer',
            'data' => [
                'wallet_balance' => (float) $profile->wallet_balance,
                'currency' => 'INR',
                'is_wallet_enabled' => (bool) $profile->is_wallet_enabled,
                'status_message' => $profile->is_wallet_enabled
                    ? 'Wallet is active'
                    : 'Wallet feature coming soon. Your balance will appear here once enabled.',
                'transactions' => $transactions,
            ],
        ]);
    }
}
