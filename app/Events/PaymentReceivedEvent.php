<?php

namespace App\Events;

use App\Models\Merchant;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentReceivedEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Merchant $merchant,
        public float $amount,
        public string $reference,
        public string $customerName,
        public string $date
    ) {}
}
