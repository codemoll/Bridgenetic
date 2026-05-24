<?php

namespace App\Events;

use App\Models\Merchant;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WithdrawalFailedEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Merchant $merchant,
        public float $amount,
        public string $reference,
        public string $failureReason,
        public string $bankName = '',
        public string $accountNumber = ''
    ) {}
}
