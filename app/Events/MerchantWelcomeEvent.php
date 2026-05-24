<?php

namespace App\Events;

use App\Models\Merchant;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MerchantWelcomeEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(public Merchant $merchant) {}
}
