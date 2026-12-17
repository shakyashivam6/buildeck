<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'title',
    'subtitle',
    'phone',
    'whatsapp',
    'email',
    'updated_by',
])]
class SupportSetting extends Model
{
    /**
     * Get the admin user who last updated the support settings.
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Retrieve the active support settings record, creating defaults from config if none exists.
     */
    public static function current(): self
    {
        $defaults = config('buildeck.support', []);

        return static::query()->firstOrCreate(
            [],
            [
                'title' => $defaults['title'] ?? 'Need Help?',
                'subtitle' => $defaults['subtitle'] ?? 'Our support team is here to help you',
                'phone' => $defaults['phone'] ?? '+91XXXXXXXXXX',
                'whatsapp' => $defaults['whatsapp'] ?? '+91XXXXXXXXXX',
                'email' => $defaults['email'] ?? 'support@buildeck.in',
            ]
        );
    }

    /**
     * Format support settings for public customer API responses.
     *
     * @return array{title: string, subtitle: string, phone: string, whatsapp: string, email: string}
     */
    public function toApiArray(): array
    {
        return [
            'title' => (string) $this->title,
            'subtitle' => (string) $this->subtitle,
            'phone' => (string) $this->phone,
            'whatsapp' => (string) $this->whatsapp,
            'email' => (string) $this->email,
        ];
    }
}
