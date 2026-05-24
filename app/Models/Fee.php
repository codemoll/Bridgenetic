<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Fee extends Model
{
    protected $fillable = ['name', 'type', 'value', 'min_amount', 'max_amount', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'value' => 'decimal:4'];
    }
}
