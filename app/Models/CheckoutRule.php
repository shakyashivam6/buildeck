<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'platform_fee',
    'is_platform_fee_waived',
    'waive_off_label',
    'updated_by',
])]
class CheckoutRule extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'platform_fee' => 'decimal:2',
            'is_platform_fee_waived' => 'boolean',
        ];
    }

    /**
     * Get the admin user who last updated the checkout rule.
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Retrieve the active checkout rule configuration, creating a default if none exists.
     */
    public static function current(): self
    {
        return static::query()->firstOrCreate(
            [],
            [
                'platform_fee' => 0.00,
                'is_platform_fee_waived' => true,
                'waive_off_label' => 'Waived Off',
            ]
        );
    }

    /**
     * Build a standardized payment breakdown array for a given cart subtotal and delivery charge.
     *
     * @return array{
     *     items_subtotal: float,
     *     delivery_charge_total: float,
     *     platform_fee: float,
     *     is_platform_fee_waived: bool,
     *     platform_fee_waived_amount: float,
     *     payable_platform_fee: float,
     *     platform_fee_label: ?string,
     *     grand_total: float
     * }
     */
    public function calculatePaymentDetails(float $itemsSubtotal, float $deliveryChargeTotal = 0.00): array
    {
        $subtotal = round($itemsSubtotal, 2);
        $deliveryTotal = round($deliveryChargeTotal, 2);
        $configuredFee = round((float) $this->platform_fee, 2);
        $isWaived = (bool) $this->is_platform_fee_waived;
        $payablePlatformFee = $isWaived ? 0.00 : $configuredFee;
        $waivedAmount = $isWaived ? $configuredFee : 0.00;

        return [
            'items_subtotal' => $subtotal,
            'delivery_charge_total' => $deliveryTotal,
            'platform_fee' => $configuredFee,
            'is_platform_fee_waived' => $isWaived,
            'platform_fee_waived_amount' => $waivedAmount,
            'payable_platform_fee' => $payablePlatformFee,
            'platform_fee_label' => $isWaived ? ($this->waive_off_label ?: 'Waived Off') : null,
            'grand_total' => round($subtotal + $deliveryTotal + $payablePlatformFee, 2),
        ];
    }
}
