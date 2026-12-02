<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Fetch authenticated user's in-app bell notifications and unread count.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(max($request->integer('per_page', 20), 1), 100);

        $notifications = $user->notifications()->latest()->paginate($perPage);

        return response()->json([
            'auth_status' => true,
            'res' => 'success',
            'msg' => 'Notifications fetched successfully.',
            'token_type' => 'Bearer',
            'data' => [
                'unread_count' => $user->unreadNotifications()->count(),
                'notifications' => $notifications->through(fn ($notification) => [
                    'id' => $notification->id,
                    'type' => $notification->data['type'] ?? null,
                    'title' => $notification->data['title'] ?? null,
                    'body' => $notification->data['body'] ?? null,
                    'data' => $notification->data,
                    'is_read' => $notification->read_at !== null,
                    'read_at' => $notification->read_at?->toIso8601String(),
                    'created_at' => $notification->created_at?->toIso8601String(),
                ]),
            ],
        ]);
    }

    /**
     * Mark a single notification as read.
     */
    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $notification = $user->notifications()->where('id', $id)->first();

        if (! $notification) {
            return response()->json([
                'auth_status' => true,
                'res' => 'error',
                'msg' => 'Notification not found.',
                'token_type' => 'Bearer',
                'data' => [],
            ], 404);
        }

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        return response()->json([
            'auth_status' => true,
            'res' => 'success',
            'msg' => 'Notification marked as read.',
            'token_type' => 'Bearer',
            'data' => [
                'id' => $notification->id,
                'unread_count' => $user->unreadNotifications()->count(),
            ],
        ]);
    }

    /**
     * Mark all unread notifications as read.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->unreadNotifications()->update(['read_at' => now()]);

        return response()->json([
            'auth_status' => true,
            'res' => 'success',
            'msg' => 'All notifications marked as read.',
            'token_type' => 'Bearer',
            'data' => [
                'unread_count' => 0,
            ],
        ]);
    }
}
