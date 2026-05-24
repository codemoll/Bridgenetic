<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiLog;
use Illuminate\Http\Request;

class ApiLogController extends Controller
{
    /**
     * Display a paginated, searchable, filterable list of API logs with usage stats.
     */
    public function index(Request $request)
    {
        $query = ApiLog::with('merchant');

        // Search by endpoint, merchant name, or IP address
        $query->when($request->search, function ($q, $search) {
            $q->where(function ($q) use ($search) {
                $q->where('endpoint', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhereHas('merchant', function ($q) use ($search) {
                        $q->where('business_name', 'like', "%{$search}%");
                    });
            });
        });

        // Filter by HTTP method
        $query->when($request->method, fn($q, $method) => $q->where('method', $method));

        // Filter by response code range (2xx, 4xx, 5xx)
        $query->when($request->response_code, function ($q, $code) {
            match ($code) {
                '2xx' => $q->whereBetween('response_code', [200, 299]),
                '3xx' => $q->whereBetween('response_code', [300, 399]),
                '4xx' => $q->whereBetween('response_code', [400, 499]),
                '5xx' => $q->whereBetween('response_code', [500, 599]),
                default => $q,
            };
        });

        // Filter by date range
        $query->when($request->start_date, fn($q, $date) => $q->whereDate('created_at', '>=', $date));
        $query->when($request->end_date, fn($q, $date) => $q->whereDate('created_at', '<=', $date));

        // Compute usage stats based on the same filters (before pagination)
        $statsQuery = clone $query;
        $totalRequests = (clone $statsQuery)->count();
        $avgResponseTime = (clone $statsQuery)->avg('response_time_ms');
        $errorCount = (clone $statsQuery)->where('response_code', '>=', 400)->count();
        $errorRate = $totalRequests > 0 ? round(($errorCount / $totalRequests) * 100, 2) : 0;

        $topEndpoints = (clone $statsQuery)
            ->select('endpoint')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('endpoint')
            ->orderByDesc('count')
            ->limit(5)
            ->pluck('count', 'endpoint');

        $stats = [
            'total_requests' => $totalRequests,
            'avg_response_time' => round($avgResponseTime ?? 0, 2),
            'error_rate' => $errorRate,
            'top_endpoints' => $topEndpoints,
        ];

        // Paginate results
        $apiLogs = $query->latest()->paginate(15)->withQueryString();

        return view('admin.api-logs.index', compact('apiLogs', 'stats'));
    }

    /**
     * Display the full details of a single API log entry.
     */
    public function show(ApiLog $apiLog)
    {
        $apiLog->load('merchant');

        return view('admin.api-logs.show', compact('apiLog'));
    }
}
