<?php

namespace App\Listeners;

use App\Events\SecurityAlertEvent;
use App\Jobs\SendEmailNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendSecurityAlertEmail implements ShouldQueue
{
    public function handle(SecurityAlertEvent $event): void
    {
        $merchant = $event->merchant;

        SendEmailNotification::dispatch(
            $merchant->business_email,
            'security-alert',
            [
                'merchant_name' => $merchant->business_name,
                'activity' => $event->activity,
                'details' => $event->details,
                'timestamp' => $event->timestamp,
                'dashboard_url' => url('/merchant/dashboard'),
            ],
            $merchant->business_name
        );
    }
}
