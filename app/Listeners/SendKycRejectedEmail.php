<?php

namespace App\Listeners;

use App\Events\KycRejectedEvent;
use App\Jobs\SendEmailNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendKycRejectedEmail implements ShouldQueue
{
    public function handle(KycRejectedEvent $event): void
    {
        $merchant = $event->merchant;

        SendEmailNotification::dispatch(
            $merchant->business_email,
            'kyc-rejected',
            [
                'merchant_name' => $merchant->business_name,
                'business_name' => $merchant->business_name,
                'rejection_reason' => $event->reason,
                'resubmit_url' => url('/merchant/kyc'),
            ],
            $merchant->business_name
        );
    }
}
