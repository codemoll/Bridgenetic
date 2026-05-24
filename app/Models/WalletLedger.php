<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletLedger extends Model
{
    protected $fillable = [
        'merchant_id', 'type', 'amount',
        'balance_before', 'balance_after', 'reference', 'description',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'balance_before' => 'decimal:2',
            'balance_after' => 'decimal:2',
        ];
    }

    public function merchant() { return $this->belongsTo(Merchant::class); }
}
