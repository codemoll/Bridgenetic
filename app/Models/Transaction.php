<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'merchant_id', 'customer_id', 'virtual_account_id',
        'transaction_reference', 'provider_reference',
        'provider_name', 'provider_transaction_id', 'provider_payload',
        'amount', 'fee', 'net_amount', 'currency',
        'provider_fee', 'bridgenetic_fee', 'flutterwave_reference',
        'payer_name', 'payer_bank', 'narration',
        'status', 'type', 'processed_at', 'verified_at',
    ];

    /**
     * Fields hidden from merchant-facing API serialization.
     * Provider-specific fields must never be exposed to merchants.
     */
    protected $hidden = [
        'flutterwave_reference',
        'provider_transaction_id',
        'provider_name',
        'provider_payload',
        'provider_reference',
        'provider_fee',
        'bridgenetic_fee',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'fee' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'provider_fee' => 'decimal:2',
            'bridgenetic_fee' => 'decimal:2',
            'processed_at' => 'datetime',
            'verified_at' => 'datetime',
            'provider_payload' => 'array',
        ];
    }

    public function merchant() { return $this->belongsTo(Merchant::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function virtualAccount() { return $this->belongsTo(VirtualAccount::class); }

    public function scopeSuccessful($query) { return $query->where('status', 'successful'); }
    public function scopeDeposits($query) { return $query->where('type', 'deposit'); }
    public function scopeByProvider($query, string $provider) { return $query->where('provider_name', $provider); }
}
