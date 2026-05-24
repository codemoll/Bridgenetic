<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MerchantNotification extends Model
{
    protected $fillable = [
        'merchant_id', 'title', 'message', 'type', 'icon', 'link', 'is_read',
    ];

    protected function casts(): array
    {
        return ['is_read' => 'boolean'];
    }

    public function merchant()
    {
        return $this->belongsTo(Merchant::class);
    }

    /**
     * Create a notification for a merchant.
     */
    public static function notify(int $merchantId, string $title, string $message, string $type = 'info', ?string $icon = null, ?string $link = null): self
    {
        return static::create([
            'merchant_id' => $merchantId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'icon' => $icon,
            'link' => $link,
        ]);
    }
}
