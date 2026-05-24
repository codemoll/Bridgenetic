<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReconciliationLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'type',
        'transaction_id',
        'provider_reference',
        'details',
        'status',
        'resolved_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'resolved_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function resolve(): bool
    {
        return $this->update([
            'status' => 'resolved',
            'resolved_at' => now(),
        ]);
    }

    public function ignore(): bool
    {
        return $this->update([
            'status' => 'ignored',
            'resolved_at' => now(),
        ]);
    }
}
