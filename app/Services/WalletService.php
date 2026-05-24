<?php

namespace App\Services;

use App\Exceptions\InsufficientBalanceException;
use App\Models\Merchant;
use App\Models\WalletLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WalletService
{
    /**
     * Credit the merchant's available balance.
     */
    public function credit(Merchant $merchant, float $amount, string $description, ?string $reference = null): WalletLedger
    {
        return DB::transaction(function () use ($merchant, $amount, $description, $reference) {
            $merchant = Merchant::lockForUpdate()->find($merchant->id);
            $balanceBefore = $merchant->available_balance;
            $balanceAfter = $balanceBefore + $amount;

            $merchant->update(['available_balance' => $balanceAfter]);

            return WalletLedger::create([
                'merchant_id' => $merchant->id,
                'type' => 'credit',
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference' => $reference ?? 'CR-' . Str::uuid(),
                'description' => $description,
            ]);
        });
    }

    /**
     * Debit the merchant's available balance.
     */
    public function debit(Merchant $merchant, float $amount, string $description, ?string $reference = null): WalletLedger
    {
        return DB::transaction(function () use ($merchant, $amount, $description, $reference) {
            $merchant = Merchant::lockForUpdate()->find($merchant->id);

            if ($merchant->available_balance < $amount) {
                throw new InsufficientBalanceException(
                    (float) $merchant->available_balance,
                    $amount
                );
            }

            $balanceBefore = $merchant->available_balance;
            $balanceAfter = $balanceBefore - $amount;

            if ($balanceAfter < 0) {
                throw new InsufficientBalanceException(
                    (float) $merchant->available_balance,
                    $amount
                );
            }

            $merchant->update(['available_balance' => $balanceAfter]);

            return WalletLedger::create([
                'merchant_id' => $merchant->id,
                'type' => 'debit',
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference' => $reference ?? 'DR-' . Str::uuid(),
                'description' => $description,
            ]);
        });
    }

    /**
     * Debit for withdrawal: debits (amount + fee) from available_balance,
     * adds amount to pending_balance.
     */
    public function debitForWithdrawal(Merchant $merchant, float $amount, float $fee, string $reference): WalletLedger
    {
        return DB::transaction(function () use ($merchant, $amount, $fee, $reference) {
            $merchant = Merchant::lockForUpdate()->find($merchant->id);

            $totalDebit = $amount + $fee;

            if ($merchant->available_balance < $totalDebit) {
                throw new InsufficientBalanceException(
                    (float) $merchant->available_balance,
                    $totalDebit
                );
            }

            $balanceBefore = $merchant->available_balance;
            $balanceAfter = $balanceBefore - $totalDebit;

            // Ensure available_balance never becomes negative
            if ($balanceAfter < 0) {
                throw new InsufficientBalanceException(
                    (float) $merchant->available_balance,
                    $totalDebit
                );
            }

            $merchant->update([
                'available_balance' => $balanceAfter,
                'pending_balance' => $merchant->pending_balance + $amount,
            ]);

            return WalletLedger::create([
                'merchant_id' => $merchant->id,
                'type' => 'debit',
                'amount' => $totalDebit,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference' => $reference,
                'description' => "Withdrawal debit of {$amount} + fee {$fee}",
            ]);
        });
    }

    /**
     * Complete withdrawal: debits amount from pending_balance,
     * adds to withdrawn_balance.
     */
    public function completeWithdrawal(Merchant $merchant, float $amount, string $reference): WalletLedger
    {
        return DB::transaction(function () use ($merchant, $amount, $reference) {
            $merchant = Merchant::lockForUpdate()->find($merchant->id);

            $pendingBefore = $merchant->pending_balance;

            $merchant->update([
                'pending_balance' => $merchant->pending_balance - $amount,
                'withdrawn_balance' => $merchant->withdrawn_balance + $amount,
            ]);

            return WalletLedger::create([
                'merchant_id' => $merchant->id,
                'type' => 'debit',
                'amount' => $amount,
                'balance_before' => $pendingBefore,
                'balance_after' => $pendingBefore - $amount,
                'reference' => $reference . '-COMPLETE',
                'description' => "Withdrawal completed: {$amount} moved from pending to withdrawn",
            ]);
        });
    }

    /**
     * Reverse withdrawal: returns amount from pending_balance to available_balance,
     * returns fee to available_balance.
     */
    public function reverseWithdrawal(Merchant $merchant, float $amount, float $fee, string $reference): WalletLedger
    {
        return DB::transaction(function () use ($merchant, $amount, $fee, $reference) {
            $merchant = Merchant::lockForUpdate()->find($merchant->id);

            $totalReturn = $amount + $fee;
            $balanceBefore = $merchant->available_balance;
            $balanceAfter = $balanceBefore + $totalReturn;

            $merchant->update([
                'available_balance' => $balanceAfter,
                'pending_balance' => $merchant->pending_balance - $amount,
            ]);

            return WalletLedger::create([
                'merchant_id' => $merchant->id,
                'type' => 'credit',
                'amount' => $totalReturn,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference' => $reference,
                'description' => "Withdrawal reversed: {$amount} + fee {$fee} returned to available balance",
            ]);
        });
    }
}
