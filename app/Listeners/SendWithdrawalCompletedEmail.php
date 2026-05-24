<?php

namespace App\Listeners;

use App\Events\WithdrawalCompletedEvent;
use App\Jobs\SendEmailNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendWithdrawalCompletedEmail implements ShouldQueue
{
    public function handle(WithdrawalCompletedEvent $event): void
    {
        $merchant = $event->merchant;

        SendEmailNotification::dispatch(
            $merchant->business_email,
            'withdrawal-approved',
            [
                'merchant_name' => $merchant->business_name,
                'amount' => number_format($event->amount, 2),
                'bank_name' => $event->bankName,
                'account_number' => $event->accountNumber,
                'reference' => $event->reference,
            ],
            $merchant->business_name
        );
    }
}
