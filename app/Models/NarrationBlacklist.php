<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NarrationBlacklist extends Model
{
    protected $table = 'narration_blacklist';

    protected $fillable = [
        'word',
        'category',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Scope to only active entries.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to filter by category.
     */
    public function scopeOfCategory($query, string $category)
    {
        return $query->where('category', $category);
    }
}
