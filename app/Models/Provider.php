<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Provider extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'code', 'base_url',
        'api_key', 'secret_key', 'webhook_secret', 'encryption_key',
        'is_active', 'status',
        'uptime_percentage', 'avg_response_time', 'last_health_check',
        'health_status', 'last_health_check_at',
    ];

    protected $hidden = ['api_key', 'secret_key', 'webhook_secret', 'encryption_key'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'uptime_percentage' => 'decimal:2',
            'last_health_check' => 'datetime',
            'last_health_check_at' => 'datetime',
        ];
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'provider_name', 'code');
    }
}
