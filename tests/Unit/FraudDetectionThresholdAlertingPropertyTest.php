<?php

namespace Tests\Unit;

use App\Models\Admin;
use App\Models\AdminNotification;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\SystemSetting;
use App\Models\Transaction;
use App\Models\VirtualAccount;
use App\Services\FraudDetectionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature: flutterwave-payment-infrastructure, Property 12: Fraud Detection Threshold Alerting
 *
 * For any sequence of deposits to the same virtual account, IF more than 5 deposits
 * occur within the configured time window, THEN the system SHALL flag the activity as
 * suspicious, create an admin notification, and log with category "fraud_alert".
 *
 * Validates: Requirements 20.2, 20.7
 */
class FraudDetectionThresholdAlertingPropertyTest extends TestCase
{
    use RefreshDatabase;

    private FraudDetectionService $fraudService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fraudService = new FraudDetectionService();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow(); // Reset frozen time
        parent::tearDown();
    }

    private function createMerchant(): Merchant
    {
        return Merchant::create([
            'business_name' => 'Test Business ' . uniqid(),
            'business_email' => 'test' . uniqid() . '@example.com',
            'phone' => '08012345678',
            'password' => 'password123',
            'status' => 'active',
            'available_balance' => 0.00,
            'pending_balance' => 0.00,
            'withdrawn_balance' => 0.00,
        ]);
    }

    private function createAdmin(): Admin
    {
        return Admin::create([
            'name' => 'Admin ' . uniqid(),
            'email' => 'admin' . uniqid() . '@example.com',
            'password' => 'password123',
            'role' => 'super_admin',
        ]);
    }

    private function createVirtualAccount(Merchant $merchant): VirtualAccount
    {
        $customer = Customer::create([
            'merchant_id' => $merchant->id,
            'customer_name' => 'Test Customer ' . uniqid(),
            'customer_email' => 'customer' . uniqid() . '@example.com',
            'customer_phone' => '08012345678',
        ]);

        return VirtualAccount::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'account_number' => '00' . mt_rand(10000000, 99999999),
            'account_name' => 'Test Account ' . uniqid(),
            'bank_name' => 'Test Bank',
            'provider_reference' => 'REF-' . uniqid(),
            'provider_name' => 'flutterwave',
            'status' => 'active',
        ]);
    }

    private function createDeposit(VirtualAccount $account, ?string $createdAt = null): Transaction
    {
        $transaction = new Transaction([
            'merchant_id' => $account->merchant_id,
            'customer_id' => $account->customer_id,
            'virtual_account_id' => $account->id,
            'transaction_reference' => 'TXN-' . uniqid() . '-' . mt_rand(1000, 9999),
            'provider_reference' => 'PROV-' . uniqid(),
            'provider_name' => 'flutterwave',
            'amount' => round(mt_rand(100, 1000000) / 100, 2),
            'fee' => round(mt_rand(10, 1000) / 100, 2),
            'net_amount' => round(mt_rand(90, 999000) / 100, 2),
            'currency' => 'NGN',
            'status' => 'successful',
            'type' => 'deposit',
        ]);

        if ($createdAt) {
            $transaction->timestamps = false;
            $transaction->created_at = $createdAt;
            $transaction->updated_at = $createdAt;
        }

        $transaction->save();

        return $transaction;
    }

    // ─── Generator ───────────────────────────────────────────────────────

    /**
     * Generate 120+ deposit sequences with varying counts and timing.
     *
     * Returns arrays of:
     * - deposit_count: number of deposits to create
     * - window_minutes: configured velocity window
     * - threshold: configured velocity threshold
     * - within_window: whether deposits are within the time window
     * - expected_suspicious: whether the activity should be flagged
     */
    private function generateDepositSequences(): array
    {
        $sequences = [];

        // ── Sequences that EXCEED threshold (should be flagged) ── 50 cases
        for ($i = 0; $i < 50; $i++) {
            $threshold = mt_rand(3, 8); // configurable threshold
            $windowMinutes = mt_rand(3, 15); // configurable window
            $depositCount = $threshold + mt_rand(1, 5); // always exceeds threshold

            $sequences[] = [
                'deposit_count' => $depositCount,
                'window_minutes' => $windowMinutes,
                'threshold' => $threshold,
                'within_window' => true,
                'expected_suspicious' => true,
            ];
        }

        // ── Sequences at EXACTLY threshold (should NOT be flagged, >threshold required) ── 20 cases
        for ($i = 0; $i < 20; $i++) {
            $threshold = mt_rand(3, 10);
            $windowMinutes = mt_rand(3, 15);

            $sequences[] = [
                'deposit_count' => $threshold, // exactly at threshold, not exceeding
                'window_minutes' => $windowMinutes,
                'threshold' => $threshold,
                'within_window' => true,
                'expected_suspicious' => false,
            ];
        }

        // ── Sequences BELOW threshold (should NOT be flagged) ── 25 cases
        for ($i = 0; $i < 25; $i++) {
            $threshold = mt_rand(5, 10);
            $windowMinutes = mt_rand(3, 15);
            $depositCount = mt_rand(1, $threshold - 1); // below threshold

            $sequences[] = [
                'deposit_count' => $depositCount,
                'window_minutes' => $windowMinutes,
                'threshold' => $threshold,
                'within_window' => true,
                'expected_suspicious' => false,
            ];
        }

        // ── Sequences OUTSIDE window (should NOT be flagged even if count exceeds) ── 15 cases
        for ($i = 0; $i < 15; $i++) {
            $threshold = mt_rand(3, 7);
            $windowMinutes = mt_rand(3, 10);
            $depositCount = $threshold + mt_rand(1, 5); // exceeds threshold but outside window

            $sequences[] = [
                'deposit_count' => $depositCount,
                'window_minutes' => $windowMinutes,
                'threshold' => $threshold,
                'within_window' => false, // deposits are outside the window
                'expected_suspicious' => false,
            ];
        }

        // ── Default threshold (5) with varying deposit counts ── 15 cases
        for ($i = 0; $i < 15; $i++) {
            $depositCount = mt_rand(6, 15); // always exceeds default threshold of 5

            $sequences[] = [
                'deposit_count' => $depositCount,
                'window_minutes' => 5, // default window
                'threshold' => 5, // default threshold
                'within_window' => true,
                'expected_suspicious' => true,
            ];
        }

        return $sequences;
    }

    // ─── Property Tests ──────────────────────────────────────────────────

    /**
     * Property 12: Fraud Detection Threshold Alerting
     *
     * Generate 100+ sequences of deposits to same virtual account.
     * Assert: if >5 deposits in configured window, activity is flagged as suspicious.
     * Assert: admin notification is created with category 'fraud_alert'.
     *
     * **Validates: Requirements 20.2, 20.7**
     */
    public function test_property_fraud_detection_threshold_alerting(): void
    {
        $sequences = $this->generateDepositSequences();

        $this->assertGreaterThanOrEqual(
            100,
            count($sequences),
            'Property test must generate at least 100 deposit sequences. Got: ' . count($sequences)
        );

        // Create at least one admin so notifications can be created
        $admin = $this->createAdmin();

        foreach ($sequences as $seqIndex => $sequence) {
            $merchant = $this->createMerchant();
            $account = $this->createVirtualAccount($merchant);

            // Configure thresholds
            SystemSetting::set('fraud_deposit_velocity_window', (string) $sequence['window_minutes']);
            SystemSetting::set('fraud_deposit_velocity_threshold', (string) $sequence['threshold']);

            // Clear previous notifications and audit logs for clean assertion
            AdminNotification::where('admin_id', $admin->id)->delete();
            AuditLog::where('auditable_type', VirtualAccount::class)
                ->where('auditable_id', $account->id)
                ->delete();

            // Freeze time so now() is consistent between deposit creation and velocity check
            $frozenNow = Carbon::now();
            Carbon::setTestNow($frozenNow);

            // Create deposits
            for ($d = 0; $d < $sequence['deposit_count']; $d++) {
                if ($sequence['within_window']) {
                    // Spread deposits within the configured window (0 to window-1 minutes ago)
                    $secondsAgo = mt_rand(0, max(0, ($sequence['window_minutes'] - 1) * 60));
                    $createdAt = $frozenNow->copy()->subSeconds($secondsAgo)->format('Y-m-d H:i:s');
                } else {
                    // Place deposits well OUTSIDE the window (window + 2 to window + 60 minutes ago)
                    $minutesAgo = $sequence['window_minutes'] + mt_rand(2, 60);
                    $createdAt = $frozenNow->copy()->subMinutes($minutesAgo)->format('Y-m-d H:i:s');
                }

                $this->createDeposit($account, $createdAt);
            }

            // Check deposit velocity
            $isSuspicious = $this->fraudService->checkDepositVelocity($account);

            $seqLabel = sprintf(
                'Sequence %d (deposits=%d, threshold=%d, window=%d min, within_window=%s)',
                $seqIndex,
                $sequence['deposit_count'],
                $sequence['threshold'],
                $sequence['window_minutes'],
                $sequence['within_window'] ? 'yes' : 'no'
            );

            // Assert: checkDepositVelocity returns correct result
            $this->assertEquals(
                $sequence['expected_suspicious'],
                $isSuspicious,
                "Velocity check mismatch. {$seqLabel}. " .
                "Expected suspicious=" . ($sequence['expected_suspicious'] ? 'true' : 'false') .
                ", Got=" . ($isSuspicious ? 'true' : 'false')
            );

            // If suspicious, flag it and verify notification + audit log
            if ($isSuspicious) {
                $this->fraudService->flagSuspicious('deposit_velocity', $account, [
                    'account_number' => $account->account_number,
                    'deposit_count' => $sequence['deposit_count'],
                    'window_minutes' => $sequence['window_minutes'],
                    'threshold' => $sequence['threshold'],
                ]);

                // Assert: admin notification is created
                $notification = AdminNotification::where('admin_id', $admin->id)
                    ->where('title', 'LIKE', '%Fraud Alert%')
                    ->latest()
                    ->first();

                $this->assertNotNull(
                    $notification,
                    "Admin notification should be created when activity is flagged. {$seqLabel}"
                );

                $this->assertEquals(
                    'error',
                    $notification->type,
                    "Notification type should be 'error' for fraud alerts. {$seqLabel}"
                );

                // Assert: audit log is created with category 'fraud_alert'
                $auditLog = AuditLog::where('auditable_type', VirtualAccount::class)
                    ->where('auditable_id', $account->id)
                    ->where('action', 'fraud_alert')
                    ->latest()
                    ->first();

                $this->assertNotNull(
                    $auditLog,
                    "Audit log with action 'fraud_alert' should be created. {$seqLabel}"
                );

                $this->assertEquals(
                    'deposit_velocity',
                    $auditLog->old_values['category'] ?? null,
                    "Audit log should contain category 'deposit_velocity'. {$seqLabel}"
                );
            }
        }
    }

    /**
     * Property 12 sub-assertion: flagSuspicious always creates both notification and audit log.
     *
     * For any suspicious flagging, the system SHALL create an admin notification
     * AND an audit log entry with action 'fraud_alert'.
     *
     * **Validates: Requirements 20.2, 20.7**
     */
    public function test_property_flag_suspicious_creates_notification_and_audit_log(): void
    {
        $admin = $this->createAdmin();
        $cases = 0;

        for ($i = 0; $i < 50; $i++) {
            $merchant = $this->createMerchant();
            $account = $this->createVirtualAccount($merchant);

            $depositCount = mt_rand(6, 20);
            $windowMinutes = mt_rand(3, 10);

            // Clear previous state
            $notificationCountBefore = AdminNotification::where('admin_id', $admin->id)->count();
            $auditCountBefore = AuditLog::where('action', 'fraud_alert')->count();

            // Flag the activity
            $this->fraudService->flagSuspicious('deposit_velocity', $account, [
                'account_number' => $account->account_number,
                'deposit_count' => $depositCount,
                'window_minutes' => $windowMinutes,
                'threshold' => 5,
            ]);

            $notificationCountAfter = AdminNotification::where('admin_id', $admin->id)->count();
            $auditCountAfter = AuditLog::where('action', 'fraud_alert')->count();

            // Assert: notification count increased
            $this->assertGreaterThan(
                $notificationCountBefore,
                $notificationCountAfter,
                "Admin notification should be created on flagSuspicious call. Case {$i}"
            );

            // Assert: audit log count increased
            $this->assertGreaterThan(
                $auditCountBefore,
                $auditCountAfter,
                "Audit log with 'fraud_alert' action should be created. Case {$i}"
            );

            // Assert: audit log has correct structure
            $latestAudit = AuditLog::where('action', 'fraud_alert')
                ->where('auditable_type', VirtualAccount::class)
                ->where('auditable_id', $account->id)
                ->latest()
                ->first();

            $this->assertNotNull($latestAudit, "Audit log should exist for case {$i}");
            $this->assertEquals('deposit_velocity', $latestAudit->old_values['category'] ?? null);
            $this->assertArrayHasKey('deposit_count', $latestAudit->new_values ?? []);
            $this->assertEquals($depositCount, $latestAudit->new_values['deposit_count']);

            $cases++;
        }

        $this->assertGreaterThanOrEqual(50, $cases, 'Should have tested at least 50 flagging cases');
    }

    /**
     * Property 12 sub-assertion: Deposits outside the window do not trigger alerts.
     *
     * For any number of deposits that occurred BEFORE the configured time window,
     * the system SHALL NOT flag the activity as suspicious.
     *
     * **Validates: Requirements 20.2**
     */
    public function test_property_deposits_outside_window_not_flagged(): void
    {
        $cases = 0;

        for ($i = 0; $i < 30; $i++) {
            $merchant = $this->createMerchant();
            $account = $this->createVirtualAccount($merchant);

            $windowMinutes = mt_rand(3, 10);
            $threshold = mt_rand(3, 7);
            $depositCount = $threshold + mt_rand(2, 10); // well above threshold

            SystemSetting::set('fraud_deposit_velocity_window', (string) $windowMinutes);
            SystemSetting::set('fraud_deposit_velocity_threshold', (string) $threshold);

            // Freeze time for consistency
            $frozenNow = Carbon::now();
            Carbon::setTestNow($frozenNow);

            // Create all deposits well OUTSIDE the window
            for ($d = 0; $d < $depositCount; $d++) {
                $minutesAgo = $windowMinutes + mt_rand(2, 60); // always well outside window
                $createdAt = $frozenNow->copy()->subMinutes($minutesAgo)->format('Y-m-d H:i:s');
                $this->createDeposit($account, $createdAt);
            }

            $isSuspicious = $this->fraudService->checkDepositVelocity($account);

            $this->assertFalse(
                $isSuspicious,
                sprintf(
                    'Deposits outside window should NOT be flagged. Case %d: ' .
                    'deposits=%d, threshold=%d, window=%d min (all deposits older than window)',
                    $i, $depositCount, $threshold, $windowMinutes
                )
            );

            $cases++;
        }

        $this->assertGreaterThanOrEqual(30, $cases, 'Should have tested at least 30 outside-window cases');
    }
}
