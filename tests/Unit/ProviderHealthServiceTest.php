<?php

namespace Tests\Unit;

use App\Models\Provider;
use App\Models\SystemSetting;
use App\Services\ProviderHealthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Tests\TestCase;

class ProviderHealthServiceTest extends TestCase
{
    use RefreshDatabase;

    private ProviderHealthService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ProviderHealthService();
    }

    private function createProvider(string $code = 'flutterwave', string $healthStatus = 'operational'): Provider
    {
        return Provider::create([
            'name' => ucfirst($code),
            'code' => $code,
            'base_url' => 'https://api.example.com',
            'api_key' => 'test-key',
            'secret_key' => 'test-secret',
            'is_active' => true,
            'status' => 'operational',
            'health_status' => $healthStatus,
        ]);
    }

    private function insertProviderLog(string $providerName, int $httpStatus, int $responseTimeMs = 200, ?Carbon $createdAt = null): void
    {
        DB::table('provider_logs')->insert([
            'provider_name' => $providerName,
            'endpoint' => '/v3/test',
            'http_status' => $httpStatus,
            'response_time_ms' => $responseTimeMs,
            'created_at' => ($createdAt ?? Carbon::now())->format('Y-m-d H:i:s'),
        ]);
    }

    // --- calculateAvailability tests ---

    public function test_calculate_availability_returns_100_when_no_logs_exist(): void
    {
        $this->createProvider();

        $availability = $this->service->calculateAvailability('flutterwave');

        $this->assertEquals(100.0, $availability);
    }

    public function test_calculate_availability_returns_100_when_all_requests_succeed(): void
    {
        $this->createProvider();

        for ($i = 0; $i < 10; $i++) {
            $this->insertProviderLog('flutterwave', 200);
        }

        $availability = $this->service->calculateAvailability('flutterwave');

        $this->assertEquals(100.0, $availability);
    }

    public function test_calculate_availability_counts_4xx_as_available(): void
    {
        $this->createProvider();

        for ($i = 0; $i < 5; $i++) {
            $this->insertProviderLog('flutterwave', 200);
        }
        for ($i = 0; $i < 5; $i++) {
            $this->insertProviderLog('flutterwave', 404);
        }

        $availability = $this->service->calculateAvailability('flutterwave');

        $this->assertEquals(100.0, $availability);
    }

    public function test_calculate_availability_excludes_5xx_responses(): void
    {
        $this->createProvider();

        for ($i = 0; $i < 8; $i++) {
            $this->insertProviderLog('flutterwave', 200);
        }
        for ($i = 0; $i < 2; $i++) {
            $this->insertProviderLog('flutterwave', 500);
        }

        $availability = $this->service->calculateAvailability('flutterwave');

        $this->assertEquals(80.0, $availability);
    }

    public function test_calculate_availability_respects_rolling_window(): void
    {
        $this->createProvider();

        // Old logs outside the window (6 minutes ago)
        for ($i = 0; $i < 5; $i++) {
            $this->insertProviderLog('flutterwave', 500, 200, Carbon::now()->subMinutes(6));
        }

        // Recent logs within the window
        for ($i = 0; $i < 10; $i++) {
            $this->insertProviderLog('flutterwave', 200);
        }

        $availability = $this->service->calculateAvailability('flutterwave', 5);

        $this->assertEquals(100.0, $availability);
    }

    // --- calculateErrorRate tests ---

    public function test_calculate_error_rate_returns_0_when_no_logs_exist(): void
    {
        $this->createProvider();

        $errorRate = $this->service->calculateErrorRate('flutterwave');

        $this->assertEquals(0.0, $errorRate);
    }

    public function test_calculate_error_rate_returns_0_when_all_requests_succeed(): void
    {
        $this->createProvider();

        for ($i = 0; $i < 10; $i++) {
            $this->insertProviderLog('flutterwave', 200);
        }

        $errorRate = $this->service->calculateErrorRate('flutterwave');

        $this->assertEquals(0.0, $errorRate);
    }

    public function test_calculate_error_rate_correctly_calculates_percentage(): void
    {
        $this->createProvider();

        for ($i = 0; $i < 7; $i++) {
            $this->insertProviderLog('flutterwave', 200);
        }
        for ($i = 0; $i < 3; $i++) {
            $this->insertProviderLog('flutterwave', 500);
        }

        $errorRate = $this->service->calculateErrorRate('flutterwave');

        $this->assertEquals(30.0, $errorRate);
    }

    public function test_calculate_error_rate_includes_502_503_504(): void
    {
        $this->createProvider();

        for ($i = 0; $i < 5; $i++) {
            $this->insertProviderLog('flutterwave', 200);
        }
        $this->insertProviderLog('flutterwave', 500);
        $this->insertProviderLog('flutterwave', 502);
        $this->insertProviderLog('flutterwave', 503);
        $this->insertProviderLog('flutterwave', 504);
        $this->insertProviderLog('flutterwave', 200);

        $errorRate = $this->service->calculateErrorRate('flutterwave');

        $this->assertEquals(40.0, $errorRate);
    }

    // --- checkAndAlert tests ---

    public function test_check_and_alert_marks_provider_degraded_when_error_rate_exceeds_threshold(): void
    {
        $provider = $this->createProvider('flutterwave', 'operational');

        // Create 10 logs: 8 success, 2 errors = 20% error rate (> 10% threshold)
        for ($i = 0; $i < 8; $i++) {
            $this->insertProviderLog('flutterwave', 200);
        }
        for ($i = 0; $i < 2; $i++) {
            $this->insertProviderLog('flutterwave', 500);
        }

        $this->service->checkAndAlert('flutterwave');

        $provider->refresh();
        $this->assertEquals('degraded', $provider->health_status);
        $this->assertNotNull($provider->last_health_check_at);
    }

    public function test_check_and_alert_does_not_degrade_when_sample_size_below_minimum(): void
    {
        $provider = $this->createProvider('flutterwave', 'operational');

        // Only 5 logs (below minimum of 10): all errors
        for ($i = 0; $i < 5; $i++) {
            $this->insertProviderLog('flutterwave', 500);
        }

        $this->service->checkAndAlert('flutterwave');

        $provider->refresh();
        $this->assertEquals('operational', $provider->health_status);
    }

    public function test_check_and_alert_does_not_degrade_when_error_rate_below_threshold(): void
    {
        $provider = $this->createProvider('flutterwave', 'operational');

        // 10 logs: 9 success, 1 error = 10% error rate (not > 10% threshold)
        for ($i = 0; $i < 9; $i++) {
            $this->insertProviderLog('flutterwave', 200);
        }
        $this->insertProviderLog('flutterwave', 500);

        $this->service->checkAndAlert('flutterwave');

        $provider->refresh();
        $this->assertEquals('operational', $provider->health_status);
    }

    public function test_check_and_alert_recovers_to_operational_when_error_rate_drops(): void
    {
        $provider = $this->createProvider('flutterwave', 'degraded');

        // 10 logs: all success = 0% error rate (below threshold)
        for ($i = 0; $i < 10; $i++) {
            $this->insertProviderLog('flutterwave', 200);
        }

        $this->service->checkAndAlert('flutterwave');

        $provider->refresh();
        $this->assertEquals('operational', $provider->health_status);
    }

    public function test_check_and_alert_stays_degraded_when_error_rate_still_high(): void
    {
        $provider = $this->createProvider('flutterwave', 'degraded');

        // 10 logs: 7 success, 3 errors = 30% error rate (still above threshold)
        for ($i = 0; $i < 7; $i++) {
            $this->insertProviderLog('flutterwave', 200);
        }
        for ($i = 0; $i < 3; $i++) {
            $this->insertProviderLog('flutterwave', 500);
        }

        $this->service->checkAndAlert('flutterwave');

        $provider->refresh();
        $this->assertEquals('degraded', $provider->health_status);
    }

    public function test_check_and_alert_uses_configurable_threshold(): void
    {
        $provider = $this->createProvider('flutterwave', 'operational');

        // Set threshold to 50%
        SystemSetting::set('provider_health_error_threshold', '50');

        // 10 logs: 6 success, 4 errors = 40% error rate (below 50% threshold)
        for ($i = 0; $i < 6; $i++) {
            $this->insertProviderLog('flutterwave', 200);
        }
        for ($i = 0; $i < 4; $i++) {
            $this->insertProviderLog('flutterwave', 500);
        }

        $this->service->checkAndAlert('flutterwave');

        $provider->refresh();
        $this->assertEquals('operational', $provider->health_status);
    }

    public function test_check_and_alert_uses_configurable_window(): void
    {
        $provider = $this->createProvider('flutterwave', 'operational');

        // Set window to 2 minutes
        SystemSetting::set('provider_health_window_minutes', '2');

        // Logs from 3 minutes ago (outside 2-minute window) — all errors
        for ($i = 0; $i < 10; $i++) {
            $this->insertProviderLog('flutterwave', 500, 200, Carbon::now()->subMinutes(3));
        }

        // Recent logs within 2-minute window — all success
        for ($i = 0; $i < 10; $i++) {
            $this->insertProviderLog('flutterwave', 200);
        }

        $this->service->checkAndAlert('flutterwave');

        $provider->refresh();
        $this->assertEquals('operational', $provider->health_status);
    }

    // --- getMetrics tests ---

    public function test_get_metrics_returns_complete_metrics_array(): void
    {
        $provider = $this->createProvider('flutterwave', 'operational');

        for ($i = 0; $i < 8; $i++) {
            $this->insertProviderLog('flutterwave', 200, 150);
        }
        for ($i = 0; $i < 2; $i++) {
            $this->insertProviderLog('flutterwave', 500, 500);
        }

        $metrics = $this->service->getMetrics('flutterwave');

        $this->assertArrayHasKey('availability', $metrics);
        $this->assertArrayHasKey('avg_response_time', $metrics);
        $this->assertArrayHasKey('error_rate', $metrics);
        $this->assertArrayHasKey('status', $metrics);
        $this->assertArrayHasKey('request_count', $metrics);
        $this->assertArrayHasKey('last_check', $metrics);

        $this->assertEquals(80.0, $metrics['availability']);
        $this->assertEquals(20.0, $metrics['error_rate']);
        $this->assertEquals(10, $metrics['request_count']);
        $this->assertEquals('operational', $metrics['status']);
        // Average: (8*150 + 2*500) / 10 = 2200/10 = 220
        $this->assertEquals(220.0, $metrics['avg_response_time']);
    }

    public function test_get_metrics_returns_defaults_when_no_logs(): void
    {
        $this->createProvider('flutterwave', 'operational');

        $metrics = $this->service->getMetrics('flutterwave');

        $this->assertEquals(100.0, $metrics['availability']);
        $this->assertEquals(0.0, $metrics['error_rate']);
        $this->assertEquals(0.0, $metrics['avg_response_time']);
        $this->assertEquals(0, $metrics['request_count']);
        $this->assertEquals('operational', $metrics['status']);
    }

    public function test_check_and_alert_does_nothing_for_nonexistent_provider(): void
    {
        // Should not throw an exception
        $this->service->checkAndAlert('nonexistent_provider');

        $this->assertTrue(true); // If we get here, no exception was thrown
    }

    public function test_check_and_alert_creates_admin_notification_on_degradation(): void
    {
        $provider = $this->createProvider('flutterwave', 'operational');

        // Create an admin so notifications can be created
        \App\Models\Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@test.com',
            'password' => 'password',
        ]);

        // 10 logs: 8 success, 2 errors = 20% error rate (> 10% threshold)
        for ($i = 0; $i < 8; $i++) {
            $this->insertProviderLog('flutterwave', 200);
        }
        for ($i = 0; $i < 2; $i++) {
            $this->insertProviderLog('flutterwave', 500);
        }

        $this->service->checkAndAlert('flutterwave');

        $provider->refresh();
        $this->assertEquals('degraded', $provider->health_status);

        // Verify admin notification was created
        $this->assertDatabaseHas('admin_notifications', [
            'title' => 'Provider Status Change: Flutterwave',
            'type' => 'error',
        ]);
    }
}
