<?php

namespace App\Listeners;

use App\Events\KycApprovedEvent;
use App\Jobs\SendEmailNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendKycApprovedEmail implements ShouldQueue
{
    public function handle(KycApprovedEvent $event): void
    {
        $merchant = $event->merchant;

        SendEmailNotification::dispatch(
            $merchant->business_email,
            'kyc-approved',
            [
                'merchant_name' => $merchant->business_name,
                'business_name' => $merchant->business_name,
                'dashboard_url' => url('/merchant/dashboard'),
            ],
            $merchant->business_name
        );
    }
}
