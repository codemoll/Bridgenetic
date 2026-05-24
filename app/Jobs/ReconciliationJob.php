<?php

namespace App\Jobs;

use App\Models\SystemSetting;
use App\Services\NotificationService;
use App\Services\ReconciliationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Scheduled job that runs the reconciliation process.
 *
 * Compares internal transaction records with Flutterwave records
 * to detect missing, mismatched, or duplicate transactions and
 * attempts auto-recovery where possible.
 *
 * Frequency is configurable via SystemSetting 'reconciliation_frequency_minutes'
 * (default: 15 minutes).
 */
class ReconciliationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 1;

    /**
     * The maximum number of seconds the job can run.
     */
    public int $timeout = 90;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(ReconciliationService $reconciliationService): void
    {
        Log::info('ReconciliationJob: Starting scheduled reconciliation');

        try {
            $result = $reconciliationService->reconcile();

            Log::info('ReconciliationJob: Reconciliation completed', $result);
        } catch (\Exception $e) {
            Log::error('ReconciliationJob: Reconciliation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    /**
     * Get the configurable frequency in minutes from SystemSetting.
     *
     * @return int Frequency in minutes (default: 15)
     */
    public static function getFrequencyMinutes(): int
    {
        return (int) SystemSetting::get('reconciliation_frequency_minutes', 15);
    }

    /**
     * Handle a job failure after all retries are exhausted.
     *
     * Logs failure details and creates an admin notification.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('ReconciliationJob: Job permanently failed', [
            'exception' => $exception->getMessage(),
            'attempts' => $this->attempts(),
            'timestamp' => now()->toIso8601String(),
        ]);

        NotificationService::notifyAllAdminsStatic(
            title: 'Reconciliation Job Failed',
            message: "ReconciliationJob failed. Error: {$exception->getMessage()}",
            type: 'error',
            link: '/brid/system-logs'
        );
    }
}
