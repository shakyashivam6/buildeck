<?php

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class OrderPlacedCustomerNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public Order $order,
    ) {
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, class-string|string>
     */
    public function via(object $notifiable): array
    {
        return ['database', FcmChannel::class];
    }

    /**
     * Get the array representation of the notification for the in-app bell.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $itemsCount = $this->order->items()->count();

        return [
            'type' => 'order_placed',
            'title' => 'Order Confirmed',
            'body' => "Your order {$this->order->order_number} of ₹" . number_format($this->order->grand_total, 2) . ' has been placed successfully.',
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'grand_total' => $this->order->grand_total,
            'items_count' => $itemsCount,
            'payment_status' => $this->order->payment_status,
        ];
    }

    /**
     * Get the FCM push notification payload.
     *
     * @return array{title: string, body: string, data: array<string, mixed>}
     */
    public function toFcm(object $notifiable): array
    {
        $payload = $this->toArray($notifiable);

        return [
            'title' => $payload['title'],
            'body' => $payload['body'],
            'data' => [
                'type' => $payload['type'],
                'order_id' => $this->order->id,
                'order_number' => $this->order->order_number,
                'grand_total' => $this->order->grand_total,
            ],
        ];
    }
}
