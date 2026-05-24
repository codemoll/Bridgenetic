<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebhookLog extends Model
{
    protected $fillable = [
        'merchant_id', 'event', 'url', 'payload',
        'response_code', 'response_body', 'attempts',
        'status', 'next_retry_at',
        'delivery_attempts', 'last_attempt_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'next_retry_at' => 'datetime',
            'last_attempt_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function merchant() { return $this->belongsTo(Merchant::class); }

    public function deliveries() { return $this->hasMany(WebhookDelivery::class); }
}
