<?php

use App\Jobs\ReconciliationJob;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Schedule;

Schedule::command('queue:work --stop-when-empty')->everyMinute();

// Reconciliation job: configurable frequency (default: every 15 minutes)
try {
    $reconciliationFrequency = (int) SystemSetting::get('reconciliation_frequency_minutes', 15);
} catch (\Throwable $e) {
    $reconciliationFrequency = 15;
}
Schedule::job(new ReconciliationJob())->cron("*/{$reconciliationFrequency} * * * *");
