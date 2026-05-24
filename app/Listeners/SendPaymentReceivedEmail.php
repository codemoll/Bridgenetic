<?php

namespace App\Listeners;

use App\Events\PaymentReceivedEvent;
use App\Jobs\SendEmailNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendPaymentReceivedEmail implements ShouldQueue
{
    public function handle(PaymentReceivedEvent $event): void
    {
        $merchant = $event->merchant;

        SendEmailNotification::dispatch(
            $merchant->business_email,
            'transaction-successful',
            [
                'merchant_name' => $merchant->business_name,
                'amount' => number_format($event->amount, 2),
                'reference' => $event->reference,
                'customer_name' => $event->customerName,
                'date' => $event->date,
            ],
            $merchant->business_name
        );
    }
}
