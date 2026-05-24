<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminNotification extends Model
{
    protected $fillable = [
        'admin_id', 'title', 'message', 'type', 'is_read', 'link',
    ];

    protected function casts(): array
    {
        return ['is_read' => 'boolean'];
    }

    public function admin() { return $this->belongsTo(Admin::class); }
}
