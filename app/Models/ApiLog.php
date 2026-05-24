<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiLog extends Model
{
    protected $fillable = [
        'merchant_id', 'method', 'endpoint', 'request_headers',
        'request_body', 'response_body', 'response_code',
        'ip_address', 'response_time_ms',
    ];

    protected function casts(): array
    {
        return [
            'request_headers' => 'array',
            'request_body' => 'array',
            'response_body' => 'array',
        ];
    }

    public function merchant() { return $this->belongsTo(Merchant::class); }
}
