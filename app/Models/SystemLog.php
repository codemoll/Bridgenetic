<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemLog extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'level', 'message', 'context', 'source', 'stack_trace',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
        ];
    }
}
