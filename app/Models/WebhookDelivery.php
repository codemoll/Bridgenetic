<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebhookDelivery extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'webhook_log_id',
        'attempt_number',
        'http_status',
        'response_time_ms',
        'response_body',
        'status',
        'scheduled_at',
        'attempted_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'http_status' => 'integer',
            'response_time_ms' => 'integer',
            'scheduled_at' => 'datetime',
            'attempted_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function webhookLog()
    {
        return $this->belongsTo(WebhookLog::class);
    }
}
