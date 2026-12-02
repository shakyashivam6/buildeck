<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\VendorProfile;
use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class OrderReceivedVendorNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @param Collection<int, OrderItem> $vendorItems
     */
    public function __construct(
        public Order $order,
        public VendorProfile $vendorProfile,
        public Collection $vendorItems,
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
        $vendorSubtotal = round((float) $this->vendorItems->sum('total_price'), 2);
        $deliveryCharge = round((float) ($this->vendorItems->first()?->vendor_delivery_charge ?? 0), 2);
        $itemsSummary = $this->vendorItems->map(fn (OrderItem $item) => [
            'product_id' => $item->product_id,
            'product_name' => $item->product?->name,
            'quantity' => $item->quantity,
            'uom_name' => $item->uom?->name,
            'total_price' => $item->total_price,
        ])->values()->all();

        $customerName = $this->order->user?->name ?? 'Customer';

        return [
            'type' => 'vendor_new_order',
            'title' => 'New Order Received',
            'body' => "New order {$this->order->order_number} from {$customerName} ({$this->vendorItems->count()} item(s), ₹" . number_format($vendorSubtotal + $deliveryCharge, 2) . ').',
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'vendor_id' => $this->vendorProfile->id,
            'vendor_subtotal' => $vendorSubtotal,
            'vendor_delivery_charge' => $deliveryCharge,
            'vendor_total' => round($vendorSubtotal + $deliveryCharge, 2),
            'items_count' => $this->vendorItems->count(),
            'items' => $itemsSummary,
            'delivery_address' => $this->order->delivery_address,
            'delivery_mobile' => $this->order->delivery_mobile,
            'delivery_alternate_mobile' => $this->order->delivery_alternate_mobile,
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
                'vendor_id' => $this->vendorProfile->id,
                'vendor_total' => $payload['vendor_total'],
                'items_count' => $payload['items_count'],
            ],
        ];
    }
}
