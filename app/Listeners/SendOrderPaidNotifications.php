<?php

namespace App\Listeners;

use App\Events\OrderPaid;
use App\Notifications\OrderPlacedCustomerNotification;
use App\Notifications\OrderReceivedVendorNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendOrderPaidNotifications implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Handle the OrderPaid event by queuing customer and vendor notifications.
     */
    public function handle(OrderPaid $event): void
    {
        $order = $event->order->loadMissing(['user', 'items.vendor.user', 'items.product', 'items.uom']);

        if ($order->user) {
            $order->user->notify(new OrderPlacedCustomerNotification($order));
        }

        $itemsByVendor = $order->items->groupBy('vendor_id');

        foreach ($itemsByVendor as $vendorItems) {
            $vendorProfile = $vendorItems->first()?->vendor;
            $vendorUser = $vendorProfile?->user;

            if (! $vendorUser) {
                continue;
            }

            $vendorUser->notify(new OrderReceivedVendorNotification($order, $vendorProfile, $vendorItems));
        }
    }
}
