<?php

namespace App\Notifications\Channels;

use App\Services\FcmService;
use Illuminate\Notifications\Notification;

class FcmChannel
{
    /**
     * Create a new FCM notification channel instance.
     */
    public function __construct(
        protected FcmService $fcmService,
    ) {
    }

    /**
     * Send the given notification via Firebase Cloud Messaging.
     */
    public function send(object $notifiable, Notification $notification): void
    {
        if (!method_exists($notifiable, 'routeNotificationFor')) {
            return;
        }

        $token = $notifiable->routeNotificationFor('fcm', $notification);

        if (!is_string($token) || trim($token) === '') {
            return;
        }

        if (!method_exists($notification, 'toFcm')) {
            return;
        }

        /** @var array{title?: string, body?: string, data?: array<string, mixed>} $payload */
        $payload = $notification->toFcm($notifiable);

        $this->fcmService->sendToToken(
            token: $token,
            title: (string) ($payload['title'] ?? ''),
            body: (string) ($payload['body'] ?? ''),
            data: is_array($payload['data'] ?? null) ? $payload['data'] : [],
        );
    }
}
