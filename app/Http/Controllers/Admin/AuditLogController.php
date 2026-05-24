<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    /**
     * Display a paginated, searchable, filterable list of audit logs.
     */
    public function index(Request $request)
    {
        $query = AuditLog::query();

        // Search by action, entity type (auditable_type), or user
        $query->when($request->search, function ($q, $search) {
            $q->where(function ($q) use ($search) {
                $q->where('action', 'like', "%{$search}%")
                    ->orWhere('auditable_type', 'like', "%{$search}%")
                    ->orWhere('user_type', 'like', "%{$search}%")
                    ->orWhere('user_id', 'like', "%{$search}%");
            });
        });

        // Filter by action type
        $query->when($request->action, fn($q, $action) => $q->where('action', $action));

        // Filter by date range
        $query->when($request->start_date, fn($q, $date) => $q->whereDate('created_at', '>=', $date));
        $query->when($request->end_date, fn($q, $date) => $q->whereDate('created_at', '<=', $date));

        // Paginate results (15 per page)
        $auditLogs = $query->latest()->paginate(15)->withQueryString();

        return view('admin.audit-logs.index', compact('auditLogs'));
    }

    /**
     * Display the details of a single audit log entry with old/new values.
     */
    public function show(AuditLog $auditLog)
    {
        return view('admin.audit-logs.show', compact('auditLog'));
    }
}
