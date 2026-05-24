<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Dispute extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id', 'merchant_id', 'type', 'reason',
        'description', 'amount', 'status', 'resolution',
        'resolved_by', 'resolved_at', 'evidence_path',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'resolved_at' => 'datetime',
        ];
    }

    public function transaction() { return $this->belongsTo(Transaction::class); }
    public function merchant() { return $this->belongsTo(Merchant::class); }
    public function resolver() { return $this->belongsTo(Admin::class, 'resolved_by'); }
}
