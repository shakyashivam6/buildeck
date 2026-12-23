<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Product Master
 *
 * @property int $id
 * @property int|null $vendor_id
 * @property int $sub_category_id
 * @property int|null $brand_id
 * @property int $base_uom_id
 * @property string $name
 * @property string $slug
 * @property string|null $sku
 * @property string|null $description
 * @property array<string, mixed>|null $specifications
 * @property string|null $packing_rule_desc
 * @property string|null $cover_image
 * @property array<string>|null $gallery_images
 * @property bool $is_active
 * @property bool $is_featured
 * @property string|null $badge_text
 */
class Product extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = [
        'cover_image_url',
        'gallery_image_urls',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'sub_category_id',
        'brand_id',
        'base_uom_id',
        'name',
        'slug',
        'sku',
        'description',
        'specifications',
        'faqs',
        'returns_policy',
        'variant_attributes_schema',
        'packing_rule_desc',
        'cover_image',
        'gallery_images',
        'is_active',
        'is_featured',
        'is_deal_of_week',
        'deal_sort_order',
        'tax_label',
        'highlight_tags',
        'badge_text',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'specifications' => 'array',
            'faqs' => 'array',
            'variant_attributes_schema' => 'array',
            'gallery_images' => 'array',
            'highlight_tags' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'is_deal_of_week' => 'boolean',
            'deal_sort_order' => 'integer',
        ];
    }

    /**
     * URL of the cover image.
     */
    public function getCoverImageUrlAttribute(): ?string
    {
        if (! $this->cover_image) {
            return null;
        }

        if (str_starts_with($this->cover_image, 'http://') || str_starts_with($this->cover_image, 'https://')) {
            return $this->cover_image;
        }

        return asset('storage/' . $this->cover_image);
    }

    /**
     * URLs of gallery images.
     *
     * @return list<string>
     */
    public function getGalleryImageUrlsAttribute(): array
    {
        if (! is_array($this->gallery_images) || empty($this->gallery_images)) {
            return [];
        }

        return array_values(array_map(function ($img) {
            if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://')) {
                return $img;
            }

            return asset('storage/' . $img);
        }, $this->gallery_images));
    }

    /**
     * Sub Category.
     */
    public function subCategory(): BelongsTo
    {
        return $this->belongsTo(SubCategory::class);
    }

    /**
     * Brand.
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * Base UOM for standardized inventory and conversions.
     */
    public function baseUom(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasure::class, 'base_uom_id');
    }

    /**
     * Vendor Profile (if vendor-specific product).
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(VendorProfile::class, 'vendor_id');
    }

    /**
     * All Unit Pricing configurations for this product.
     */
    public function uomPrices(): HasMany
    {
        return $this->hasMany(ProductUomPrice::class);
    }

    /**
     * Primary / Default e-commerce selling unit price.
     */
    public function defaultUomPrice(): HasOne
    {
        return $this->hasOne(ProductUomPrice::class)->where('is_default_selling_unit', true);
    }

    /**
     * Vendor inventory listings for this product.
     */
    public function vendorProducts(): HasMany
    {
        return $this->hasMany(VendorProduct::class, 'product_id');
    }

    /**
     * Cart items referencing this product.
     */
    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class, 'product_id');
    }
}

