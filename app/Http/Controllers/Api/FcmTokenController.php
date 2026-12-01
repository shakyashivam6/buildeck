<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FcmTokenController extends Controller
{
    /**
     * Store or update the authenticated user's FCM device token.
     */
    public function update(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'fcm_token' => ['required', 'string', 'max:4096'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'auth_status' => true,
                'res' => 'error',
                'msg' => $validator->errors()->first(),
                'data' => $validator->errors(),
                'token_type' => 'Bearer',
            ], 422);
        }

        $user = $request->user();
        $user->update([
            'fcm_token' => $validator->validated()['fcm_token'],
        ]);

        return response()->json([
            'auth_status' => true,
            'res' => 'success',
            'msg' => 'FCM token updated successfully.',
            'data' => [
                'user_id' => $user->id,
                'fcm_token_registered' => true,
            ],
            'token_type' => 'Bearer',
        ]);
    }

    /**
     * Remove the authenticated user's FCM device token.
     */
    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->update([
            'fcm_token' => null,
        ]);

        return response()->json([
            'auth_status' => true,
            'res' => 'success',
            'msg' => 'FCM token removed successfully.',
            'data' => [
                'user_id' => $user->id,
                'fcm_token_registered' => false,
            ],
            'token_type' => 'Bearer',
        ]);
    }
}
