<?php

namespace App\Providers;

use App\Events\DepositReceived;
use App\Events\KycApprovedEvent;
use App\Events\KycRejectedEvent;
use App\Events\MerchantWelcomeEvent;
use App\Events\PaymentReceivedEvent;
use App\Events\SecurityAlertEvent;
use App\Events\WebhookDeliveryFailedEvent;
use App\Events\WithdrawalCompletedEvent;
use App\Events\WithdrawalFailedEvent;
use App\Listeners\SendDepositNotification;
use App\Listeners\SendKycApprovedEmail;
use App\Listeners\SendKycRejectedEmail;
use App\Listeners\SendMerchantWelcomeEmail;
use App\Listeners\SendPaymentReceivedEmail;
use App\Listeners\SendSecurityAlertEmail;
use App\Listeners\SendWebhookDeliveryFailedEmail;
use App\Listeners\SendWithdrawalCompletedEmail;
use App\Listeners\SendWithdrawalFailedEmail;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        DepositReceived::class => [
            SendDepositNotification::class,
        ],
        MerchantWelcomeEvent::class => [
            SendMerchantWelcomeEmail::class,
        ],
        KycApprovedEvent::class => [
            SendKycApprovedEmail::class,
        ],
        KycRejectedEvent::class => [
            SendKycRejectedEmail::class,
        ],
        PaymentReceivedEvent::class => [
            SendPaymentReceivedEmail::class,
        ],
        WithdrawalCompletedEvent::class => [
            SendWithdrawalCompletedEmail::class,
        ],
        WithdrawalFailedEvent::class => [
            SendWithdrawalFailedEmail::class,
        ],
        WebhookDeliveryFailedEvent::class => [
            SendWebhookDeliveryFailedEmail::class,
        ],
        SecurityAlertEvent::class => [
            SendSecurityAlertEmail::class,
        ],
    ];
}
