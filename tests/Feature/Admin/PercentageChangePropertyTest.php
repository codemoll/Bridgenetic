<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\ReportController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionClass;
use Tests\TestCase;

/**
 * Property Test: Period comparison percentage change calculation.
 *
 * For any pair of current period value and previous period value (both non-negative,
 * previous period > 0), the displayed percentage change SHALL equal
 * ((current - previous) / previous) × 100, rounded to 2 decimal places.
 *
 * @group property-tests
 * @group admin-dashboard-redesign
 * @group Property4-PercentageChangeCalculation
 */
class PercentageChangePropertyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Get access to the private percentageChange method via reflection.
     */
    private function getPercentageChangeMethod(): \ReflectionMethod
    {
        $reflection = new ReflectionClass(ReportController::class);
        $method = $reflection->getMethod('percentageChange');
        $method->setAccessible(true);

        return $method;
    }

    /**
     * Generate a random non-negative float value.
     */
    private function randomNonNegativeValue(): float
    {
        $strategies = [
            // Small integers
            fn() => (float)rand(0, 100),
            // Large integers
            fn() => (float)rand(100, 1000000),
            // Small decimals
            fn() => rand(0, 10000) / 100,
            // Large decimals
            fn() => rand(10000, 99999999) / 100,
            // Very small positive
            fn() => rand(1, 99) / 1000,
            // Zero
            fn() => 0.0,
            // Exact integers as floats
            fn() => (float)rand(1, 50000),
            // Values with many decimal places
            fn() => rand(1, 9999999) / 10000,
        ];

        $strategy = $strategies[array_rand($strategies)];
        return $strategy();
    }

    /**
     * Generate a random positive float value (> 0) for use as previous period.
     */
    private function randomPositiveValue(): float
    {
        $strategies = [
            // Small positive integers
            fn() => (float)rand(1, 100),
            // Large positive integers
            fn() => (float)rand(100, 1000000),
            // Small positive decimals
            fn() => rand(1, 10000) / 100,
            // Large positive decimals
            fn() => rand(10000, 99999999) / 100,
            // Very small positive
            fn() => rand(1, 99) / 1000,
            // Medium values
            fn() => rand(500, 50000) / 10,
            // Values with precision
            fn() => rand(1, 9999999) / 10000,
        ];

        $strategy = $strategies[array_rand($strategies)];
        $value = $strategy();

        // Ensure it's strictly positive
        return max(0.001, $value);
    }

    /**
     * Property: For any pair (current >= 0, previous > 0), percentageChange equals
     * ((current - previous) / previous) * 100 rounded to 2 decimal places.
     *
     * @test
     */
    public function percentage_change_equals_formula_for_any_valid_pair(): void
    {
        $controller = new ReportController();
        $method = $this->getPercentageChangeMethod();
        $iterations = 150;

        for ($i = 0; $i < $iterations; $i++) {
            $current = $this->randomNonNegativeValue();
            $previous = $this->randomPositiveValue();

            $result = $method->invoke($controller, $current, $previous);
            $expected = round((($current - $previous) / $previous) * 100, 2);

            $this->assertEquals(
                $expected,
                $result,
                "percentageChange({$current}, {$previous}) = {$result}, expected {$expected}. Iteration: {$i}"
            );
        }
    }

    /**
     * Property: When current equals previous (both > 0), percentage change is always 0.
     *
     * @test
     */
    public function percentage_change_is_zero_when_current_equals_previous(): void
    {
        $controller = new ReportController();
        $method = $this->getPercentageChangeMethod();
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $value = $this->randomPositiveValue();

            $result = $method->invoke($controller, $value, $value);

            $this->assertEquals(
                0.0,
                $result,
                "percentageChange({$value}, {$value}) should be 0, got {$result}. Iteration: {$i}"
            );
        }
    }

    /**
     * Property: When current > previous by a significant margin, percentage change is always positive.
     * We ensure the difference is large enough that rounding to 2 decimal places won't produce 0.
     *
     * @test
     */
    public function percentage_change_is_positive_when_current_exceeds_previous(): void
    {
        $controller = new ReportController();
        $method = $this->getPercentageChangeMethod();
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // Use values where current is at least 1% greater than previous
            // to ensure the rounded result is still positive
            $previous = rand(1, 10000) / 10; // 0.1 to 1000
            $multiplier = 1 + (rand(1, 200) / 100); // 1.01 to 3.0
            $current = $previous * $multiplier;

            $result = $method->invoke($controller, $current, $previous);

            // The expected value is ((current - previous) / previous) * 100
            $expected = round((($current - $previous) / $previous) * 100, 2);

            $this->assertGreaterThan(
                0,
                $result,
                "percentageChange({$current}, {$previous}) should be positive, got {$result}. Expected: {$expected}. Iteration: {$i}"
            );
        }
    }

    /**
     * Property: When current < previous, percentage change is always negative.
     *
     * @test
     */
    public function percentage_change_is_negative_when_current_less_than_previous(): void
    {
        $controller = new ReportController();
        $method = $this->getPercentageChangeMethod();
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $previous = $this->randomPositiveValue();
            // Ensure current < previous (but still non-negative)
            $current = $previous * (rand(1, 99) / 100); // 1% to 99% of previous

            $result = $method->invoke($controller, $current, $previous);

            $this->assertLessThan(
                0,
                $result,
                "percentageChange({$current}, {$previous}) should be negative, got {$result}. Iteration: {$i}"
            );
        }
    }

    /**
     * Property: When current is 0 and previous > 0, percentage change is always -100.
     *
     * @test
     */
    public function percentage_change_is_negative_100_when_current_is_zero(): void
    {
        $controller = new ReportController();
        $method = $this->getPercentageChangeMethod();
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $previous = $this->randomPositiveValue();

            $result = $method->invoke($controller, 0.0, $previous);

            $this->assertEquals(
                -100.0,
                $result,
                "percentageChange(0, {$previous}) should be -100, got {$result}. Iteration: {$i}"
            );
        }
    }

    /**
     * Property: When previous is 0 and current > 0, percentage change is 100 (special case).
     *
     * @test
     */
    public function percentage_change_handles_zero_previous_with_positive_current(): void
    {
        $controller = new ReportController();
        $method = $this->getPercentageChangeMethod();
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $current = $this->randomPositiveValue();

            $result = $method->invoke($controller, $current, 0.0);

            $this->assertEquals(
                100.0,
                $result,
                "percentageChange({$current}, 0) should be 100 (special case), got {$result}. Iteration: {$i}"
            );
        }
    }

    /**
     * Property: When both current and previous are 0, percentage change is 0.
     *
     * @test
     */
    public function percentage_change_is_zero_when_both_are_zero(): void
    {
        $controller = new ReportController();
        $method = $this->getPercentageChangeMethod();

        $result = $method->invoke($controller, 0.0, 0.0);

        $this->assertEquals(
            0.0,
            $result,
            "percentageChange(0, 0) should be 0, got {$result}"
        );
    }

    /**
     * Property: When current is double the previous, percentage change is always 100%.
     *
     * @test
     */
    public function percentage_change_is_100_when_current_is_double_previous(): void
    {
        $controller = new ReportController();
        $method = $this->getPercentageChangeMethod();
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $previous = $this->randomPositiveValue();
            $current = $previous * 2;

            $result = $method->invoke($controller, $current, $previous);

            $this->assertEquals(
                100.0,
                $result,
                "percentageChange({$current}, {$previous}) should be 100 (doubled), got {$result}. Iteration: {$i}"
            );
        }
    }

    /**
     * Property: Percentage change result is always rounded to 2 decimal places.
     *
     * @test
     */
    public function percentage_change_result_has_at_most_2_decimal_places(): void
    {
        $controller = new ReportController();
        $method = $this->getPercentageChangeMethod();
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $current = $this->randomNonNegativeValue();
            $previous = $this->randomPositiveValue();

            $result = $method->invoke($controller, $current, $previous);

            // Check that rounding to 2 decimal places doesn't change the value
            $this->assertEquals(
                round($result, 2),
                $result,
                "percentageChange({$current}, {$previous}) = {$result} has more than 2 decimal places. Iteration: {$i}"
            );
        }
    }
}
