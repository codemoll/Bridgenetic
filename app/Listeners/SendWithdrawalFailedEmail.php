<?php

namespace App\Listeners;

use App\Events\WithdrawalFailedEvent;
use App\Jobs\SendEmailNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendWithdrawalFailedEmail implements ShouldQueue
{
    public function handle(WithdrawalFailedEvent $event): void
    {
        $merchant = $event->merchant;

        SendEmailNotification::dispatch(
            $merchant->business_email,
            'withdrawal-rejected',
            [
                'merchant_name' => $merchant->business_name,
                'amount' => number_format($event->amount, 2),
                'reason' => $event->failureReason,
                'reference' => $event->reference,
            ],
            $merchant->business_name
        );
    }
}
