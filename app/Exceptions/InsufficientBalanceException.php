<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientBalanceException extends RuntimeException
{
    protected float $availableBalance;
    protected float $requiredAmount;

    /**
     * Create a new InsufficientBalanceException.
     *
     * Supports two calling conventions:
     * - new InsufficientBalanceException(float $available, float $required)
     * - new InsufficientBalanceException(string $message) (legacy)
     */
    public function __construct(
        string|float $availableOrMessage = 0.00,
        float $requiredAmount = 0.00,
        int $code = 0,
        ?\Throwable $previous = null
    ) {
        if (is_string($availableOrMessage)) {
            // Legacy string message constructor
            $this->availableBalance = 0.00;
            $this->requiredAmount = 0.00;
            parent::__construct($availableOrMessage, $code, $previous);
        } else {
            // New typed constructor with available/required amounts
            $this->availableBalance = $availableOrMessage;
            $this->requiredAmount = $requiredAmount;

            $message = sprintf(
                'Insufficient balance. Available: %.2f, Required: %.2f',
                $this->availableBalance,
                $this->requiredAmount
            );

            parent::__construct($message, $code, $previous);
        }
    }

    public function getAvailableBalance(): float
    {
        return $this->availableBalance;
    }

    public function getRequiredAmount(): float
    {
        return $this->requiredAmount;
    }
}
