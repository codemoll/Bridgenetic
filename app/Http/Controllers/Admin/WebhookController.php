<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendMerchantWebhook;
use App\Models\WebhookDelivery;
use App\Models\WebhookLog;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    /**
     * Display a paginated, filterable list of webhook logs with delivery stats.
     */
    public function index(Request $request)
    {
        $query = WebhookLog::with('merchant');

        // Search by event, URL, or merchant name
        $query->when($request->search, function ($q, $search) {
            $q->where(function ($q) use ($search) {
                $q->where('event', 'like', "%{$search}%")
                  ->orWhere('url', 'like', "%{$search}%")
                  ->orWhereHas('merchant', function ($mq) use ($search) {
                      $mq->where('business_name', 'like', "%{$search}%");
                  });
            });
        });

        // Filter by status
        $query->when($request->status, fn($q, $status) => $q->where('status', $status));

        // Filter by event type
        $query->when($request->event, fn($q, $event) => $q->where('event', $event));

        // Compute delivery stats based on the same filters (before pagination)
        $statsQuery = clone $query;
        $stats = [
            'total_sent' => (clone $statsQuery)->count(),
            'success_rate' => $this->calculateSuccessRate($statsQuery),
            'failed_count' => WebhookLog::where('status', 'failed')->count(),
            'avg_delivery_time' => $this->calculateAvgDeliveryTime(clone $statsQuery),
        ];

        // Paginate results
        $webhooks = $query->latest()->paginate(15)->withQueryString();

        return view('admin.webhooks.index', compact('webhooks', 'stats'));
    }

    /**
     * Display the full details of a single webhook log entry.
     */
    public function show(WebhookLog $webhookLog)
    {
        $webhookLog->load('merchant');

        return view('admin.webhooks.show', compact('webhookLog'));
    }

    /**
     * Retry a failed webhook delivery by dispatching the SendMerchantWebhook job.
     */
    public function retry(WebhookLog $webhookLog)
    {
        if ($webhookLog->status !== 'failed') {
            return back()->with('error', 'Only failed webhooks can be retried.');
        }

        SendMerchantWebhook::dispatch($webhookLog);

        return back()->with('success', 'Webhook retry has been queued.');
    }

    /**
     * Calculate the success rate percentage for the given query.
     */
    private function calculateSuccessRate($query): float
    {
        $total = (clone $query)->count();

        if ($total === 0) {
            return 0;
        }

        $successful = (clone $query)->where('status', 'sent')->count();

        return round(($successful / $total) * 100, 2);
    }

    /**
     * Calculate the average delivery time in seconds based on created_at to updated_at difference
     * for successfully delivered webhooks.
     */
    private function calculateAvgDeliveryTime($query): ?float
    {
        $avgSeconds = (clone $query)
            ->where('status', 'sent')
            ->selectRaw('AVG(TIMESTAMPDIFF(SECOND, created_at, updated_at)) as avg_time')
            ->value('avg_time');

        return $avgSeconds ? round($avgSeconds, 2) : null;
    }

    /**
     * List webhook delivery attempts with filtering.
     *
     * Supports filtering by status, webhook_log_id, and date range.
     * Returns paginated delivery attempts with associated webhook log info.
     */
    public function deliveries(Request $request)
    {
        $query = WebhookDelivery::with('webhookLog.merchant');

        // Filter by status
        $query->when($request->status, fn($q, $status) => $q->where('status', $status));

        // Filter by specific webhook log
        $query->when($request->webhook_log_id, fn($q, $id) => $q->where('webhook_log_id', $id));

        // Filter by date range
        $query->when($request->start_date, fn($q, $date) => $q->whereDate('created_at', '>=', $date));
        $query->when($request->end_date, fn($q, $date) => $q->whereDate('created_at', '<=', $date));

        // Compute summary stats
        $statsQuery = clone $query;
        $stats = [
            'total_attempts' => (clone $statsQuery)->count(),
            'successful' => (clone $statsQuery)->where('status', 'success')->count(),
            'failed' => (clone $statsQuery)->where('status', 'failed')->count(),
            'pending' => (clone $statsQuery)->where('status', 'pending')->count(),
        ];

        $deliveries = $query->latest('created_at')->paginate(15)->withQueryString();

        return response()->json([
            'success' => true,
            'data' => [
                'deliveries' => $deliveries,
                'stats' => $stats,
            ],
        ]);
    }
}
