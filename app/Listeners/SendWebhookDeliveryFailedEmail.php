<?php

namespace App\Listeners;

use App\Events\WebhookDeliveryFailedEvent;
use App\Jobs\SendEmailNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendWebhookDeliveryFailedEmail implements ShouldQueue
{
    public function handle(WebhookDeliveryFailedEvent $event): void
    {
        $merchant = $event->merchant;

        SendEmailNotification::dispatch(
            $merchant->business_email,
            'webhook-failure',
            [
                'merchant_name' => $merchant->business_name,
                'endpoint_url' => $event->endpointUrl,
                'failure_reason' => $event->failureReason,
                'attempts' => (string) $event->attempts,
                'last_attempt' => $event->lastAttempt,
                'dashboard_url' => url('/merchant/dashboard'),
            ],
            $merchant->business_name
        );
    }
}
