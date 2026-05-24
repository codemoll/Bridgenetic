<?php

namespace App\Listeners;

use App\Events\MerchantWelcomeEvent;
use App\Jobs\SendEmailNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendMerchantWelcomeEmail implements ShouldQueue
{
    public function handle(MerchantWelcomeEvent $event): void
    {
        $merchant = $event->merchant;

        SendEmailNotification::dispatch(
            $merchant->business_email,
            'merchant-welcome',
            [
                'merchant_name' => $merchant->business_name,
                'business_name' => $merchant->business_name,
                'login_url' => url('/login'),
            ],
            $merchant->business_name
        );
    }
}
