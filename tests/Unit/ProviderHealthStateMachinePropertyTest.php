<?php

namespace Tests\Unit;

use App\Models\Admin;
use App\Models\Provider;
use App\Models\SystemSetting;
use App\Services\ProviderHealthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * Feature: flutterwave-payment-infrastructure, Property 11: Provider Health State Machine
 *
 * For any sequence of Flutterwave API responses within a rolling window, IF the error rate
 * (HTTP >= 500 responses / total responses) exceeds the configured threshold AND the sample
 * size >= 10, THEN provider status SHALL be "degraded". IF the error rate subsequently drops
 * below the threshold for one full window duration, THEN status SHALL return to "operational".
 *
 * Validates: Requirements 17.2, 17.3, 17.5
 */
class ProviderHealthStateMachinePropertyTest extends TestCase
{
    use RefreshDatabase;

    private ProviderHealthService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ProviderHealthService();

        // Create an admin so notifications can be created
        Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@propertytest.com',
            'password' => bcrypt('password'),
        ]);
    }

    private function createProvider(string $code = 'flutterwave', string $healthStatus = 'operational'): Provider
    {
        return Provider::create([
            'name' => ucfirst($code),
            'code' => $code,
            'base_url' => 'https://api.flutterwave.com',
            'api_key' => 'test-key',
            'secret_key' => 'test-secret',
            'is_active' => true,
            'status' => 'operational',
            'health_status' => $healthStatus,
        ]);
    }

    private function insertProviderLog(string $providerName, int $httpStatus, ?Carbon $createdAt = null): void
    {
        DB::table('provider_logs')->insert([
            'provider_name' => $providerName,
            'endpoint' => '/v3/test',
            'http_status' => $httpStatus,
            'response_time_ms' => mt_rand(50, 2000),
            'created_at' => ($createdAt ?? Carbon::now())->format('Y-m-d H:i:s'),
        ]);
    }

    private function clearScenarioData(): void
    {
        DB::table('provider_logs')->delete();
        Provider::query()->delete();
    }

    // ─── Generators ──────────────────────────────────────────────────────

    /**
     * Generate a random sequence of API responses (mix of success and 5xx).
     *
     * @param int $totalRequests Number of requests in the sequence
     * @param float $errorRatio Approximate ratio of 5xx responses (0.0 to 1.0)
     * @return array Array of HTTP status codes
     */
    private function generateResponseSequence(int $totalRequests, float $errorRatio): array
    {
        $responses = [];
        $errorCount = (int) round($totalRequests * $errorRatio);
        $successCount = $totalRequests - $errorCount;

        // Add success responses (mix of 2xx and 4xx — both count as "available")
        $successStatuses = [200, 201, 204, 400, 401, 403, 404, 422];
        for ($i = 0; $i < $successCount; $i++) {
            $responses[] = $successStatuses[array_rand($successStatuses)];
        }

        // Add error responses (5xx)
        $errorStatuses = [500, 502, 503, 504];
        for ($i = 0; $i < $errorCount; $i++) {
            $responses[] = $errorStatuses[array_rand($errorStatuses)];
        }

        // Shuffle to randomize order
        shuffle($responses);

        return $responses;
    }

    // ─── Property Tests ──────────────────────────────────────────────────

    /**
     * Property 11: Provider Health State Machine — Degradation
     *
     * For any sequence of API responses where error rate > threshold AND sample >= 10,
     * the provider status SHALL transition to "degraded".
     *
     * Generates 100+ random scenarios and asserts the degradation property holds.
     *
     * **Validates: Requirements 17.2, 17.3**
     */
    public function test_property_provider_degrades_when_error_rate_exceeds_threshold(): void
    {
        $testedCount = 0;

        // ── Scenarios with default threshold (10%) ── 40 cases
        for ($i = 0; $i < 40; $i++) {
            $this->clearScenarioData();

            $total = mt_rand(10, 100);
            // Error ratio must be > 10% (threshold)
            $errorRatio = mt_rand(12, 100) / 100; // 12% to 100%

            $provider = $this->createProvider('flutterwave', 'operational');
            SystemSetting::set('provider_health_error_threshold', '10');
            SystemSetting::set('provider_health_min_sample_size', '10');
            SystemSetting::set('provider_health_window_minutes', '5');

            $responses = $this->generateResponseSequence($total, $errorRatio);
            foreach ($responses as $httpStatus) {
                $this->insertProviderLog('flutterwave', $httpStatus);
            }

            $actualErrors = count(array_filter($responses, fn($s) => $s >= 500));
            $actualErrorRate = ($actualErrors / count($responses)) * 100;

            $this->service->checkAndAlert('flutterwave');
            $provider->refresh();

            if ($actualErrorRate > 10.0 && count($responses) >= 10) {
                $this->assertEquals(
                    'degraded',
                    $provider->health_status,
                    "Scenario {$i}: Provider should be 'degraded'. total={$total}, errors={$actualErrors}, rate={$actualErrorRate}%"
                );
                $testedCount++;
            }
        }

        // ── Scenarios with custom thresholds ── 30 cases
        for ($i = 0; $i < 30; $i++) {
            $this->clearScenarioData();

            $threshold = mt_rand(5, 50);
            $total = mt_rand(10, 80);
            // Error ratio must be > threshold
            $errorRatio = ($threshold + mt_rand(2, 40)) / 100;
            $errorRatio = min($errorRatio, 1.0);

            $provider = $this->createProvider('flutterwave', 'operational');
            SystemSetting::set('provider_health_error_threshold', (string) $threshold);
            SystemSetting::set('provider_health_min_sample_size', '10');
            SystemSetting::set('provider_health_window_minutes', '5');

            $responses = $this->generateResponseSequence($total, $errorRatio);
            foreach ($responses as $httpStatus) {
                $this->insertProviderLog('flutterwave', $httpStatus);
            }

            $actualErrors = count(array_filter($responses, fn($s) => $s >= 500));
            $actualErrorRate = ($actualErrors / count($responses)) * 100;

            $this->service->checkAndAlert('flutterwave');
            $provider->refresh();

            if ($actualErrorRate > $threshold && count($responses) >= 10) {
                $this->assertEquals(
                    'degraded',
                    $provider->health_status,
                    "Custom threshold scenario {$i}: Provider should be 'degraded'. threshold={$threshold}%, rate={$actualErrorRate}%"
                );
                $testedCount++;
            }
        }

        // ── Edge cases: exactly at minimum sample size (10) ── 15 cases
        for ($i = 0; $i < 15; $i++) {
            $this->clearScenarioData();

            $threshold = mt_rand(5, 30);
            $errorRatio = ($threshold + mt_rand(5, 50)) / 100;
            $errorRatio = min($errorRatio, 1.0);

            $provider = $this->createProvider('flutterwave', 'operational');
            SystemSetting::set('provider_health_error_threshold', (string) $threshold);
            SystemSetting::set('provider_health_min_sample_size', '10');
            SystemSetting::set('provider_health_window_minutes', '5');

            $responses = $this->generateResponseSequence(10, $errorRatio);
            foreach ($responses as $httpStatus) {
                $this->insertProviderLog('flutterwave', $httpStatus);
            }

            $actualErrors = count(array_filter($responses, fn($s) => $s >= 500));
            $actualErrorRate = ($actualErrors / count($responses)) * 100;

            $this->service->checkAndAlert('flutterwave');
            $provider->refresh();

            if ($actualErrorRate > $threshold) {
                $this->assertEquals(
                    'degraded',
                    $provider->health_status,
                    "Min sample scenario {$i}: Provider should be 'degraded'. threshold={$threshold}%, rate={$actualErrorRate}%"
                );
                $testedCount++;
            }
        }

        // ── High error rate scenarios ── 15 cases
        for ($i = 0; $i < 15; $i++) {
            $this->clearScenarioData();

            $total = mt_rand(10, 50);
            $errorRatio = mt_rand(50, 100) / 100;
            $threshold = mt_rand(5, 40);

            $provider = $this->createProvider('flutterwave', 'operational');
            SystemSetting::set('provider_health_error_threshold', (string) $threshold);
            SystemSetting::set('provider_health_min_sample_size', '10');
            SystemSetting::set('provider_health_window_minutes', '5');

            $responses = $this->generateResponseSequence($total, $errorRatio);
            foreach ($responses as $httpStatus) {
                $this->insertProviderLog('flutterwave', $httpStatus);
            }

            $actualErrors = count(array_filter($responses, fn($s) => $s >= 500));
            $actualErrorRate = ($actualErrors / count($responses)) * 100;

            $this->service->checkAndAlert('flutterwave');
            $provider->refresh();

            if ($actualErrorRate > $threshold && count($responses) >= 10) {
                $this->assertEquals(
                    'degraded',
                    $provider->health_status,
                    "High error scenario {$i}: Provider should be 'degraded'. threshold={$threshold}%, rate={$actualErrorRate}%"
                );
                $testedCount++;
            }
        }

        $this->assertGreaterThanOrEqual(
            100,
            $testedCount,
            "Property test must verify at least 100 degradation scenarios. Got: {$testedCount}"
        );
    }

    /**
     * Property 11: Provider Health State Machine — Recovery
     *
     * For any sequence of API responses where error rate drops below the threshold
     * for one full window duration, the provider status SHALL return to "operational".
     *
     * Generates 100+ random scenarios and asserts the recovery property holds.
     *
     * **Validates: Requirements 17.5**
     */
    public function test_property_provider_recovers_when_error_rate_drops_below_threshold(): void
    {
        $testedCount = 0;

        // ── Scenarios with default threshold (10%) — use 0% error to guarantee recovery ── 35 cases
        for ($i = 0; $i < 35; $i++) {
            $this->clearScenarioData();

            $total = mt_rand(10, 100);

            $provider = $this->createProvider('flutterwave', 'degraded');
            SystemSetting::set('provider_health_error_threshold', '10');
            SystemSetting::set('provider_health_min_sample_size', '10');
            SystemSetting::set('provider_health_window_minutes', '5');

            // Use 0% error ratio to guarantee recovery
            $responses = $this->generateResponseSequence($total, 0.0);
            foreach ($responses as $httpStatus) {
                $this->insertProviderLog('flutterwave', $httpStatus);
            }

            $this->service->checkAndAlert('flutterwave');
            $provider->refresh();

            $this->assertEquals(
                'operational',
                $provider->health_status,
                "Recovery scenario {$i}: Provider should be 'operational'. total={$total}, errorRate=0%"
            );
            $testedCount++;
        }

        // ── Scenarios with custom thresholds and low error rates ── 35 cases
        for ($i = 0; $i < 35; $i++) {
            $this->clearScenarioData();

            $threshold = mt_rand(15, 50);
            $total = mt_rand(10, 80);
            // Use a very low error ratio that guarantees being below threshold
            // With total >= 10 and errorRatio = 0, we always get 0 errors
            $errorRatio = 0.0;

            $provider = $this->createProvider('flutterwave', 'degraded');
            SystemSetting::set('provider_health_error_threshold', (string) $threshold);
            SystemSetting::set('provider_health_min_sample_size', '10');
            SystemSetting::set('provider_health_window_minutes', '5');

            $responses = $this->generateResponseSequence($total, $errorRatio);
            foreach ($responses as $httpStatus) {
                $this->insertProviderLog('flutterwave', $httpStatus);
            }

            $this->service->checkAndAlert('flutterwave');
            $provider->refresh();

            $this->assertEquals(
                'operational',
                $provider->health_status,
                "Custom threshold recovery {$i}: Provider should be 'operational'. threshold={$threshold}%"
            );
            $testedCount++;
        }

        // ── Scenarios with non-zero but below-threshold error rates ── 30 cases
        for ($i = 0; $i < 30; $i++) {
            $this->clearScenarioData();

            // Use larger totals to ensure rounding doesn't push us over threshold
            $threshold = mt_rand(20, 50);
            $total = mt_rand(20, 100);
            // Calculate max errors that keep us below threshold
            $maxErrors = (int) floor($total * $threshold / 100);
            // Use fewer errors than max to ensure we stay below
            $targetErrors = mt_rand(0, max(0, $maxErrors - 1));
            $errorRatio = $total > 0 ? $targetErrors / $total : 0.0;

            $provider = $this->createProvider('flutterwave', 'degraded');
            SystemSetting::set('provider_health_error_threshold', (string) $threshold);
            SystemSetting::set('provider_health_min_sample_size', '10');
            SystemSetting::set('provider_health_window_minutes', '5');

            $responses = $this->generateResponseSequence($total, $errorRatio);
            foreach ($responses as $httpStatus) {
                $this->insertProviderLog('flutterwave', $httpStatus);
            }

            $actualErrors = count(array_filter($responses, fn($s) => $s >= 500));
            $actualErrorRate = ($actualErrors / count($responses)) * 100;

            $this->service->checkAndAlert('flutterwave');
            $provider->refresh();

            if ($actualErrorRate <= $threshold && count($responses) >= 10) {
                $this->assertEquals(
                    'operational',
                    $provider->health_status,
                    "Non-zero recovery {$i}: Provider should be 'operational'. threshold={$threshold}%, rate={$actualErrorRate}%"
                );
                $testedCount++;
            }
        }

        // ── Exactly at threshold (boundary) ── 10 cases
        for ($i = 0; $i < 10; $i++) {
            $this->clearScenarioData();

            $threshold = mt_rand(10, 40);
            // Use total of 100 so we can precisely control error count
            $total = 100;
            // Exactly at threshold
            $targetErrors = (int) $threshold;
            $errorRatio = $targetErrors / $total;

            $provider = $this->createProvider('flutterwave', 'degraded');
            SystemSetting::set('provider_health_error_threshold', (string) $threshold);
            SystemSetting::set('provider_health_min_sample_size', '10');
            SystemSetting::set('provider_health_window_minutes', '5');

            $responses = $this->generateResponseSequence($total, $errorRatio);
            foreach ($responses as $httpStatus) {
                $this->insertProviderLog('flutterwave', $httpStatus);
            }

            $actualErrors = count(array_filter($responses, fn($s) => $s >= 500));
            $actualErrorRate = ($actualErrors / count($responses)) * 100;

            $this->service->checkAndAlert('flutterwave');
            $provider->refresh();

            if ($actualErrorRate <= $threshold && count($responses) >= 10) {
                $this->assertEquals(
                    'operational',
                    $provider->health_status,
                    "Boundary recovery {$i}: Provider should be 'operational'. threshold={$threshold}%, rate={$actualErrorRate}%"
                );
                $testedCount++;
            }
        }

        $this->assertGreaterThanOrEqual(
            100,
            $testedCount,
            "Property test must verify at least 100 recovery scenarios. Got: {$testedCount}"
        );
    }

    /**
     * Property 11: Provider Health State Machine — No Degradation Below Minimum Sample
     *
     * For any sequence of API responses where sample size < 10, the provider status
     * SHALL NOT transition to "degraded" regardless of error rate.
     *
     * Generates 50+ random scenarios and asserts the minimum sample property holds.
     *
     * **Validates: Requirements 17.3**
     */
    public function test_property_provider_does_not_degrade_below_minimum_sample_size(): void
    {
        $testedCount = 0;

        for ($i = 0; $i < 55; $i++) {
            $this->clearScenarioData();

            $total = mt_rand(1, 9); // Below minimum sample size of 10
            $errorRatio = mt_rand(50, 100) / 100; // High error rate (50-100%)
            $threshold = mt_rand(5, 20);

            $provider = $this->createProvider('flutterwave', 'operational');
            SystemSetting::set('provider_health_error_threshold', (string) $threshold);
            SystemSetting::set('provider_health_min_sample_size', '10');
            SystemSetting::set('provider_health_window_minutes', '5');

            $responses = $this->generateResponseSequence($total, $errorRatio);
            foreach ($responses as $httpStatus) {
                $this->insertProviderLog('flutterwave', $httpStatus);
            }

            $actualErrors = count(array_filter($responses, fn($s) => $s >= 500));
            $actualErrorRate = count($responses) > 0 ? ($actualErrors / count($responses)) * 100 : 0;

            $this->service->checkAndAlert('flutterwave');
            $provider->refresh();

            // Assert: status should remain 'operational' when sample < 10
            $this->assertEquals(
                'operational',
                $provider->health_status,
                "Scenario {$i}: Provider should NOT degrade when sample size < 10. " .
                "total={$total}, errors={$actualErrors}, rate={$actualErrorRate}%, threshold={$threshold}%"
            );
            $testedCount++;
        }

        $this->assertGreaterThanOrEqual(
            50,
            $testedCount,
            "Property test must verify at least 50 below-minimum-sample scenarios. Got: {$testedCount}"
        );
    }

    /**
     * Property 11: Provider Health State Machine — Full State Transition Cycle
     *
     * For any sequence that first causes degradation and then recovery,
     * the provider SHALL transition: operational → degraded → operational.
     *
     * Generates 30+ full cycle scenarios.
     *
     * **Validates: Requirements 17.2, 17.3, 17.5**
     */
    public function test_property_provider_full_state_transition_cycle(): void
    {
        $cycleCount = 0;

        for ($i = 0; $i < 40; $i++) {
            $this->clearScenarioData();

            $threshold = (float) mt_rand(10, 30);
            $windowMinutes = 5;

            SystemSetting::set('provider_health_error_threshold', (string) $threshold);
            SystemSetting::set('provider_health_min_sample_size', '10');
            SystemSetting::set('provider_health_window_minutes', (string) $windowMinutes);

            $provider = $this->createProvider('flutterwave', 'operational');

            // Phase 1: Generate high error rate to trigger degradation
            $degradeTotal = mt_rand(10, 30);
            $degradeErrorRatio = ($threshold + mt_rand(5, 40)) / 100;
            $degradeErrorRatio = min($degradeErrorRatio, 1.0);
            $degradeResponses = $this->generateResponseSequence($degradeTotal, $degradeErrorRatio);

            foreach ($degradeResponses as $httpStatus) {
                $this->insertProviderLog('flutterwave', $httpStatus);
            }

            $actualErrors = count(array_filter($degradeResponses, fn($s) => $s >= 500));
            $actualErrorRate = ($actualErrors / count($degradeResponses)) * 100;

            // Only proceed if error rate actually exceeds threshold
            if ($actualErrorRate <= $threshold || count($degradeResponses) < 10) {
                continue;
            }

            // Check — should degrade
            $this->service->checkAndAlert('flutterwave');
            $provider->refresh();

            $this->assertEquals(
                'degraded',
                $provider->health_status,
                "Cycle {$i} Phase 1: Provider should be 'degraded'. " .
                "ErrorRate={$actualErrorRate}%, Threshold={$threshold}%"
            );

            // Phase 2: Clear old logs and generate low error rate for recovery
            DB::table('provider_logs')->delete();

            $recoverTotal = mt_rand(10, 30);
            $recoverErrorRatio = mt_rand(0, max(0, (int) $threshold - 1)) / 100;
            $recoverResponses = $this->generateResponseSequence($recoverTotal, $recoverErrorRatio);

            foreach ($recoverResponses as $httpStatus) {
                $this->insertProviderLog('flutterwave', $httpStatus);
            }

            $recoverErrors = count(array_filter($recoverResponses, fn($s) => $s >= 500));
            $recoverErrorRate = ($recoverErrors / count($recoverResponses)) * 100;

            // Only assert recovery if error rate is actually at or below threshold
            if ($recoverErrorRate > $threshold || count($recoverResponses) < 10) {
                continue;
            }

            // Check — should recover
            $this->service->checkAndAlert('flutterwave');
            $provider->refresh();

            $this->assertEquals(
                'operational',
                $provider->health_status,
                "Cycle {$i} Phase 2: Provider should recover to 'operational'. " .
                "ErrorRate={$recoverErrorRate}%, Threshold={$threshold}%"
            );

            $cycleCount++;
        }

        $this->assertGreaterThanOrEqual(
            15,
            $cycleCount,
            "Should have completed at least 15 full state transition cycles. Got: {$cycleCount}"
        );
    }
}
