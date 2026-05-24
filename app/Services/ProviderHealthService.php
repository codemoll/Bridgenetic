<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Provider;
use App\Models\SystemSetting;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ProviderHealthService
{
    /**
     * Get comprehensive health metrics for a provider.
     *
     * Returns availability %, average response time, error rate,
     * current status, request count, and last check timestamp.
     *
     * @param string $providerName The provider code/name (e.g., 'flutterwave')
     * @return array{availability: float, avg_response_time: float, error_rate: float, status: string, request_count: int, last_check: string|null}
     */
    public function getMetrics(string $providerName): array
    {
        $windowMinutes = (int) SystemSetting::get('provider_health_window_minutes', 5);

        $availability = $this->calculateAvailability($providerName, $windowMinutes);
        $errorRate = $this->calculateErrorRate($providerName, $windowMinutes);
        $avgResponseTime = $this->calculateAverageResponseTime($providerName, $windowMinutes);
        $requestCount = $this->getRequestCount($providerName, $windowMinutes);

        $provider = Provider::where('code', $providerName)
            ->orWhere('name', $providerName)
            ->first();

        $status = $provider->health_status ?? 'operational';
        $lastCheck = $provider->last_health_check_at ?? null;

        return [
            'availability' => round($availability, 2),
            'avg_response_time' => round($avgResponseTime, 2),
            'error_rate' => round($errorRate, 2),
            'status' => $status,
            'request_count' => $requestCount,
            'last_check' => $lastCheck ? Carbon::parse($lastCheck)->toIso8601String() : null,
        ];
    }

    /**
     * Calculate the availability percentage for a provider within a rolling window.
     *
     * Availability is defined as the percentage of API calls that returned
     * an HTTP status code below 500.
     *
     * @param string $providerName The provider code/name
     * @param int $windowMinutes The rolling window in minutes (default: 5)
     * @return float Availability percentage (0.0 to 100.0)
     */
    public function calculateAvailability(string $providerName, int $windowMinutes = 5): float
    {
        $since = Carbon::now()->subMinutes($windowMinutes);

        $stats = DB::table('provider_logs')
            ->where('provider_name', $providerName)
            ->where('created_at', '>=', $since)
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN http_status < 500 THEN 1 ELSE 0 END) as successful')
            ->first();

        if (!$stats || $stats->total == 0) {
            return 100.0;
        }

        return ($stats->successful / $stats->total) * 100;
    }

    /**
     * Calculate the error rate for a provider within a rolling window.
     *
     * Error rate is defined as the percentage of API calls that returned
     * an HTTP status code of 500 or above.
     *
     * @param string $providerName The provider code/name
     * @param int $windowMinutes The rolling window in minutes (default: 5)
     * @return float Error rate percentage (0.0 to 100.0)
     */
    public function calculateErrorRate(string $providerName, int $windowMinutes = 5): float
    {
        $since = Carbon::now()->subMinutes($windowMinutes);

        $stats = DB::table('provider_logs')
            ->where('provider_name', $providerName)
            ->where('created_at', '>=', $since)
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN http_status >= 500 THEN 1 ELSE 0 END) as errors')
            ->first();

        if (!$stats || $stats->total == 0) {
            return 0.0;
        }

        return ($stats->errors / $stats->total) * 100;
    }

    /**
     * Check provider health and alert if thresholds are exceeded.
     *
     * If error rate exceeds the configured threshold (default 10%) AND the sample
     * size is at least 10 requests, the provider status is set to 'degraded' and
     * an admin notification is created.
     *
     * If the error rate drops below the threshold for one full rolling window,
     * the provider status is restored to 'operational'.
     *
     * @param string $providerName The provider code/name
     * @return void
     */
    public function checkAndAlert(string $providerName): void
    {
        $windowMinutes = (int) SystemSetting::get('provider_health_window_minutes', 5);
        $threshold = (float) SystemSetting::get('provider_health_error_threshold', 10);
        $minSampleSize = (int) SystemSetting::get('provider_health_min_sample_size', 10);

        $since = Carbon::now()->subMinutes($windowMinutes);

        $stats = DB::table('provider_logs')
            ->where('provider_name', $providerName)
            ->where('created_at', '>=', $since)
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN http_status >= 500 THEN 1 ELSE 0 END) as errors')
            ->first();

        $provider = Provider::where('code', $providerName)
            ->orWhere('name', $providerName)
            ->first();

        if (!$provider) {
            return;
        }

        $total = $stats->total ?? 0;
        $errors = $stats->errors ?? 0;

        // Update last health check timestamp
        $provider->last_health_check_at = Carbon::now();

        if ($total >= $minSampleSize) {
            $errorRate = ($errors / $total) * 100;

            if ($errorRate > $threshold) {
                // Error rate exceeds threshold — mark as degraded
                if ($provider->health_status !== 'degraded') {
                    $oldStatus = $provider->health_status ?? 'operational';
                    $provider->health_status = 'degraded';
                    $provider->save();

                    // Audit log for provider status change
                    AuditLog::create([
                        'auditable_type' => get_class($provider),
                        'auditable_id' => $provider->id,
                        'user_type' => 'system',
                        'user_id' => null,
                        'action' => 'provider_status_change',
                        'old_values' => ['health_status' => $oldStatus],
                        'new_values' => ['health_status' => 'degraded'],
                        'ip_address' => request()->ip() ?? '0.0.0.0',
                    ]);

                    NotificationService::notifyProviderStatusChange($provider, $oldStatus, 'degraded');
                } else {
                    $provider->save();
                }
            } else {
                // Error rate is below threshold — check if we can restore to operational
                $this->attemptRecovery($provider, $providerName, $windowMinutes, $threshold, $minSampleSize);
            }
        } else {
            // Not enough samples — if currently degraded, check if a full window has passed below threshold
            $this->attemptRecovery($provider, $providerName, $windowMinutes, $threshold, $minSampleSize);
        }
    }

    /**
     * Attempt to recover provider status to 'operational'.
     *
     * Recovery requires the error rate to be below the threshold for one full
     * rolling window duration.
     *
     * @param Provider $provider
     * @param string $providerName
     * @param int $windowMinutes
     * @param float $threshold
     * @param int $minSampleSize
     * @return void
     */
    private function attemptRecovery(
        Provider $provider,
        string $providerName,
        int $windowMinutes,
        float $threshold,
        int $minSampleSize
    ): void {
        if ($provider->health_status !== 'degraded') {
            $provider->save();
            return;
        }

        // Check if error rate has been below threshold for the full window
        // We verify by checking the entire window has no period exceeding the threshold
        $since = Carbon::now()->subMinutes($windowMinutes);

        $stats = DB::table('provider_logs')
            ->where('provider_name', $providerName)
            ->where('created_at', '>=', $since)
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN http_status >= 500 THEN 1 ELSE 0 END) as errors')
            ->first();

        $total = $stats->total ?? 0;
        $errors = $stats->errors ?? 0;

        // If there are enough samples and error rate is below threshold, recover
        if ($total >= $minSampleSize) {
            $errorRate = ($errors / $total) * 100;

            if ($errorRate <= $threshold) {
                $oldStatus = $provider->health_status;
                $provider->health_status = 'operational';
                $provider->save();

                // Audit log for provider status recovery
                AuditLog::create([
                    'auditable_type' => get_class($provider),
                    'auditable_id' => $provider->id,
                    'user_type' => 'system',
                    'user_id' => null,
                    'action' => 'provider_status_change',
                    'old_values' => ['health_status' => $oldStatus],
                    'new_values' => ['health_status' => 'operational'],
                    'ip_address' => request()->ip() ?? '0.0.0.0',
                ]);

                NotificationService::notifyProviderStatusChange($provider, $oldStatus, 'operational');
                return;
            }
        } elseif ($total == 0) {
            // No requests in the window — if previously degraded, we can't confirm recovery
            // Keep current status until we have enough data
            $provider->save();
            return;
        }

        $provider->save();
    }

    /**
     * Calculate the average response time for a provider within a rolling window.
     *
     * @param string $providerName The provider code/name
     * @param int $windowMinutes The rolling window in minutes
     * @return float Average response time in milliseconds
     */
    private function calculateAverageResponseTime(string $providerName, int $windowMinutes): float
    {
        $since = Carbon::now()->subMinutes($windowMinutes);

        $avg = DB::table('provider_logs')
            ->where('provider_name', $providerName)
            ->where('created_at', '>=', $since)
            ->avg('response_time_ms');

        return (float) ($avg ?? 0);
    }

    /**
     * Get the total request count for a provider within a rolling window.
     *
     * @param string $providerName The provider code/name
     * @param int $windowMinutes The rolling window in minutes
     * @return int Total number of requests
     */
    private function getRequestCount(string $providerName, int $windowMinutes): int
    {
        $since = Carbon::now()->subMinutes($windowMinutes);

        return DB::table('provider_logs')
            ->where('provider_name', $providerName)
            ->where('created_at', '>=', $since)
            ->count();
    }
}
