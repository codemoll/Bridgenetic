<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class VirtualAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'merchant_id', 'customer_id', 'account_number',
        'account_name', 'bank_name', 'provider_reference',
        'provider_name', 'provider_payload', 'status',
    ];

    /**
     * Fields hidden from merchant-facing API serialization.
     * Provider-specific fields must never be exposed to merchants.
     */
    protected $hidden = [
        'provider_reference',
        'provider_name',
        'provider_payload',
    ];

    protected function casts(): array
    {
        return ['provider_payload' => 'array'];
    }

    public function merchant() { return $this->belongsTo(Merchant::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function transactions() { return $this->hasMany(Transaction::class); }
}
