<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class VendorProfile extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'vendor_name',
        'owner_name',
        'email',
        'mobile',
        'address',
        'shop_banner',
        'state_id',
        'city_id',
        'pincode',
        'supply_radius',
        'basic_delivery_charge',
        'delivery_eta_text',
        'lat',
        'long',
        'gst',
        'aadhaar',
        'pan',
        'bussiness_certificate',
        'aadaar_doc',
        'pan_doc',
        'bussiness_certificate_doc',
        'status',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = [
        'shop_banner_url',
    ];

    /**
     * Full URL for the vendor shop banner image.
     */
    public function getShopBannerUrlAttribute(): ?string
    {
        if (! $this->shop_banner) {
            return null;
        }

        if (str_starts_with($this->shop_banner, 'http://') || str_starts_with($this->shop_banner, 'https://')) {
            return $this->shop_banner;
        }

        return asset('storage/' . $this->shop_banner);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'state_id');
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'city_id');
    }

    public function vendorProducts(): HasMany
    {
        return $this->hasMany(VendorProduct::class, 'vendor_id');
    }

    public function stockLedgers(): HasMany
    {
        return $this->hasMany(VendorStockLedger::class, 'vendor_id');
    }
}
