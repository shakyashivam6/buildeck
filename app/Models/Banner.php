<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Promotional Banner
 *
 * @property int $id
 * @property string $placement
 * @property string $title
 * @property string|null $subtitle
 * @property string|null $cta_text
 * @property string|null $image
 * @property-read string|null $image_url
 * @property array<int, string>|null $highlights
 * @property string $action_type
 * @property string|null $action_target
 * @property int $display_order
 * @property bool $is_active
 */
class Banner extends Model
{
    use HasFactory;

    /**
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = [
        'image_url',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'placement',
        'title',
        'subtitle',
        'cta_text',
        'image',
        'highlights',
        'action_type',
        'action_target',
        'display_order',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'highlights' => 'array',
            'display_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the full public URL for the banner image.
     */
    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }

        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
            return $this->image;
        }

        return asset('storage/' . $this->image);
    }
}
