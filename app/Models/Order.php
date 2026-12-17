<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'order_number',
    'user_id',
    'customer_address_id',
    'items_subtotal',
    'delivery_charge_total',
    'platform_fee',
    'is_platform_fee_waived',
    'payable_platform_fee',
    'grand_total',
    'delivery_address',
    'delivery_lat',
    'delivery_long',
    'delivery_mobile',
    'delivery_alternate_mobile',
    'payment_status',
    'order_status',
    'paid_at',
])]
class Order extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'items_subtotal' => 'float',
            'delivery_charge_total' => 'float',
            'platform_fee' => 'float',
            'is_platform_fee_waived' => 'boolean',
            'payable_platform_fee' => 'float',
            'grand_total' => 'float',
            'delivery_lat' => 'float',
            'delivery_long' => 'float',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Customer who placed the order.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Selected customer delivery address used for this order.
     */
    public function customerAddress(): BelongsTo
    {
        return $this->belongsTo(CustomerAddress::class);
    }

    /**
     * Line items included in the order.
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Payment transactions attempted for this order.
     */
    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    /**
     * Latest payment transaction for this order.
     */
    public function latestPaymentTransaction(): HasOne
    {
        return $this->hasOne(PaymentTransaction::class)->latestOfMany();
    }
}
