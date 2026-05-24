<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Merchant;
use App\Models\SystemSetting;
use App\Models\Transaction;
use App\Models\VirtualAccount;
use App\Models\Withdrawal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class FraudDetectionService
{
    /**
     * Check deposit velocity for a virtual account.
     *
     * Returns true if suspicious (>5 deposits to same account in configurable window).
     *
     * @param VirtualAccount $account
     * @return bool True if velocity threshold is exceeded (suspicious)
     */
    public function checkDepositVelocity(VirtualAccount $account): bool
    {
        $windowMinutes = (int) SystemSetting::get('fraud_deposit_velocity_window', 5);
        $threshold = (int) SystemSetting::get('fraud_deposit_velocity_threshold', 5);

        $recentDeposits = Transaction::where('virtual_account_id', $account->id)
            ->where('type', 'deposit')
            ->where('status', 'successful')
            ->where('created_at', '>=', now()->subMinutes($windowMinutes))
            ->count();

        return $recentDeposits > $threshold;
    }

    /**
     * Check if a withdrawal amount exceeds the max withdrawal threshold.
     *
     * Returns true if suspicious (exceeds max withdrawal threshold).
     *
     * @param Withdrawal $withdrawal
     * @return bool True if amount exceeds threshold (suspicious)
     */
    public function checkWithdrawalAmount(Withdrawal $withdrawal): bool
    {
        $maxThreshold = (float) SystemSetting::get(
            'fraud_max_withdrawal_amount',
            SystemSetting::get('max_withdrawal', config('platform.max_withdrawal', 10000000))
        );

        return (float) $withdrawal->amount > $maxThreshold;
    }

    /**
     * Check withdrawal failure rate for a merchant.
     *
     * Returns true if suspicious (>3 failed withdrawals in 1 hour).
     *
     * @param Merchant $merchant
     * @return bool True if failure rate threshold is exceeded (suspicious)
     */
    public function checkWithdrawalFailureRate(Merchant $merchant): bool
    {
        $windowMinutes = (int) SystemSetting::get('fraud_withdrawal_failure_window', 60);
        $threshold = (int) SystemSetting::get('fraud_withdrawal_failure_threshold', 3);

        $failedWithdrawals = Withdrawal::where('merchant_id', $merchant->id)
            ->where('status', 'failed')
            ->where('updated_at', '>=', now()->subMinutes($windowMinutes))
            ->count();

        return $failedWithdrawals > $threshold;
    }

    /**
     * Flag suspicious activity.
     *
     * Creates an admin notification, logs an audit entry with category 'fraud_alert',
     * and holds the transaction for manual review.
     *
     * @param string $category The fraud category (e.g., 'deposit_velocity', 'withdrawal_amount', 'withdrawal_failure_rate')
     * @param Model $entity The entity being flagged (Transaction, Withdrawal, VirtualAccount, etc.)
     * @param array $context Additional context about the suspicious activity
     * @return void
     */
    public function flagSuspicious(string $category, Model $entity, array $context): void
    {
        // Create audit log with category 'fraud_alert'
        AuditLog::create([
            'auditable_type' => get_class($entity),
            'auditable_id' => $entity->getKey(),
            'user_type' => 'system',
            'user_id' => null,
            'action' => 'fraud_alert',
            'old_values' => ['category' => $category],
            'new_values' => $context,
            'ip_address' => request()->ip() ?? '0.0.0.0',
        ]);

        // Create admin notification
        $title = 'Fraud Alert: ' . ucfirst(str_replace('_', ' ', $category));
        $message = $this->buildAlertMessage($category, $entity, $context);

        NotificationService::notifyAllAdminsStatic(
            $title,
            $message,
            'error',
            $this->buildAlertLink($entity)
        );

        // Hold transaction/withdrawal for manual review
        $this->holdForReview($entity);

        Log::warning('Suspicious activity flagged', [
            'category' => $category,
            'entity_type' => get_class($entity),
            'entity_id' => $entity->getKey(),
            'context' => $context,
        ]);
    }

    /**
     * Build a human-readable alert message for the notification.
     */
    private function buildAlertMessage(string $category, Model $entity, array $context): string
    {
        return match ($category) {
            'deposit_velocity' => sprintf(
                'Rapid deposits detected on account #%s — %d deposits in %d minutes.',
                $context['account_number'] ?? $entity->getKey(),
                $context['deposit_count'] ?? 0,
                $context['window_minutes'] ?? 5
            ),
            'withdrawal_amount' => sprintf(
                'Withdrawal of ₦%s exceeds maximum threshold (₦%s) for merchant #%s.',
                number_format($context['amount'] ?? 0, 2),
                number_format($context['threshold'] ?? 0, 2),
                $context['merchant_id'] ?? $entity->getAttribute('merchant_id') ?? ''
            ),
            'withdrawal_failure_rate' => sprintf(
                'Merchant #%s has %d failed withdrawals in the last %d minutes.',
                $context['merchant_id'] ?? $entity->getKey(),
                $context['failure_count'] ?? 0,
                $context['window_minutes'] ?? 60
            ),
            default => sprintf(
                'Suspicious activity detected: %s on entity #%s.',
                $category,
                $entity->getKey()
            ),
        };
    }

    /**
     * Build the admin dashboard link for the flagged entity.
     */
    private function buildAlertLink(Model $entity): ?string
    {
        return match (true) {
            $entity instanceof Transaction => '/admin/transactions?status=flagged',
            $entity instanceof Withdrawal => '/admin/withdrawals',
            $entity instanceof VirtualAccount => '/admin/virtual-accounts',
            $entity instanceof Merchant => '/admin/merchants/' . ($entity->slug ?? $entity->getKey()),
            default => null,
        };
    }

    /**
     * Hold a transaction or withdrawal for manual review.
     */
    private function holdForReview(Model $entity): void
    {
        if ($entity instanceof Transaction && $entity->status !== 'flagged') {
            $entity->update(['status' => 'flagged']);
        } elseif ($entity instanceof Withdrawal && !in_array($entity->status, ['completed', 'rejected'])) {
            $entity->update(['status' => 'held']);
        }
    }
}
