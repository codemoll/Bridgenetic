<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiKey extends Model
{
    protected $fillable = [
        'merchant_id', 'key', 'secret', 'is_active', 'last_used_at',
    ];

    protected $hidden = ['secret'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'last_used_at' => 'datetime'];
    }

    public function merchant() { return $this->belongsTo(Merchant::class); }
}
