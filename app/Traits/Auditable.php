<?php

namespace App\Traits;

use App\Models\AuditLog;

trait Auditable
{
    public static function logAudit(string $action, $model, ?array $oldValues = null, ?array $newValues = null): void
    {
        AuditLog::create([
            'auditable_type' => get_class($model),
            'auditable_id' => $model->id,
            'user_type' => auth()->guard('admin')->check() ? 'admin' : 'merchant',
            'user_id' => auth()->id(),
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
        ]);
    }
}
