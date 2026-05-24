<?php

namespace App\Events;

use App\Models\Merchant;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WebhookDeliveryFailedEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Merchant $merchant,
        public string $endpointUrl,
        public string $failureReason,
        public int $attempts,
        public string $lastAttempt
    ) {}
}
