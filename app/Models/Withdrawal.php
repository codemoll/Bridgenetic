<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Withdrawal extends Model
{
    use HasFactory;

    protected $fillable = [
        'merchant_id', 'amount', 'fee', 'bank_name',
        'account_name', 'account_number', 'bank_code',
        'flutterwave_reference', 'status', 'reference',
        'rejection_reason', 'failure_reason', 'retry_count',
        'approved_at', 'processed_at',
    ];

    /**
     * Fields hidden from merchant-facing API serialization.
     * Provider-specific fields must never be exposed to merchants.
     */
    protected $hidden = [
        'flutterwave_reference',
        'bank_code',
        'retry_count',
        'failure_reason',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'fee' => 'decimal:2',
            'retry_count' => 'integer',
            'approved_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    public function merchant() { return $this->belongsTo(Merchant::class); }
}
