<?php

namespace App\Listeners;

use App\Events\DepositReceived;
use App\Models\SystemSetting;
use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class SendDepositNotification implements ShouldQueue
{
    public function handle(DepositReceived $event): void
    {
        $transaction = $event->transaction;

        // Prevent duplicate notifications (event may fire multiple times due to sync queue)
        $cacheKey = 'deposit_notified_' . $transaction->id;
        if (\Illuminate\Support\Facades\Cache::has($cacheKey)) {
            return;
        }
        \Illuminate\Support\Facades\Cache::put($cacheKey, true, now()->addMinutes(5));

        Log::info('Deposit received', [
            'merchant_id' => $transaction->merchant_id,
            'amount' => $transaction->amount,
            'reference' => $transaction->transaction_reference,
        ]);

        // Check if email notifications are enabled
        if (!((bool) SystemSetting::get('email_notifications', '1'))) {
            return;
        }

        // Load merchant relationship if not already loaded
        $transaction->loadMissing(['merchant', 'customer']);

        $merchant = $transaction->merchant;
        if (!$merchant) {
            return;
        }

        // Send transaction-successful email to merchant via queue
        NotificationService::emailMerchant($merchant, 'transaction-successful', [
            'amount' => number_format($transaction->amount, 2),
            'reference' => $transaction->transaction_reference,
            'customer_name' => $transaction->payer_name ?? ($transaction->customer->first_name ?? 'Customer'),
            'date' => $transaction->created_at->format('M d, Y h:i A'),
        ]);

        // Create in-app notification for merchant
        NotificationService::notifyMerchantDeposit(
            $merchant,
            $transaction->amount,
            $transaction->transaction_reference,
            $transaction->payer_name ?? ($transaction->customer->customer_name ?? 'Customer')
        );
    }
}
