<?php

namespace App\Events;

use App\Models\Merchant;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WithdrawalCompletedEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Merchant $merchant,
        public float $amount,
        public string $bankName,
        public string $accountNumber,
        public string $reference
    ) {}
}
