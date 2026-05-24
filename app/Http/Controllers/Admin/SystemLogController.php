<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemLog;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SystemLogController extends Controller
{
    /**
     * Display a paginated, filterable list of system logs with statistics.
     */
    public function index(Request $request)
    {
        $query = SystemLog::query();

        // Filter by log level
        $query->when($request->level, fn($q, $level) => $q->where('level', $level));

        // Filter by date range
        $query->when($request->start_date, fn($q, $date) => $q->whereDate('created_at', '>=', $date));
        $query->when($request->end_date, fn($q, $date) => $q->whereDate('created_at', '<=', $date));

        // Compute log statistics for the last 24 hours
        $twentyFourHoursAgo = Carbon::now()->subHours(24);

        $stats = [
            'error_count_24h' => SystemLog::where('level', 'error')
                ->where('created_at', '>=', $twentyFourHoursAgo)
                ->count(),
            'warning_count_24h' => SystemLog::where('level', 'warning')
                ->where('created_at', '>=', $twentyFourHoursAgo)
                ->count(),
            'most_frequent_errors' => SystemLog::where('level', 'error')
                ->where('created_at', '>=', $twentyFourHoursAgo)
                ->select('message')
                ->selectRaw('COUNT(*) as count')
                ->groupBy('message')
                ->orderByDesc('count')
                ->limit(5)
                ->get(),
        ];

        // Paginate results
        $logs = $query->latest()->paginate(15)->withQueryString();

        return view('admin.system-logs.index', compact('logs', 'stats'));
    }

    /**
     * Display the details of a single system log entry.
     */
    public function show(SystemLog $systemLog)
    {
        return view('admin.system-logs.show', compact('systemLog'));
    }
}
