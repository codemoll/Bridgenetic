<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Fee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Property Test: Fee validation rejects negative values.
 *
 * For any negative numeric value submitted as a fee configuration amount,
 * the system SHALL reject the input and return a validation error, leaving
 * the fee configuration unchanged.
 *
 * @group property-tests
 * @group admin-dashboard-redesign
 * @group Property3-FeeValidationRejectsNegativeValues
 */
class FeeValidationPropertyTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@feetest.com',
            'password' => bcrypt('password'),
        ]);
    }

    /**
     * Generate a random negative number (integer or decimal).
     */
    private function randomNegativeNumber(): float
    {
        $strategies = [
            // Small negative integers
            fn() => -rand(1, 100),
            // Large negative integers
            fn() => -rand(1000, 999999),
            // Small negative decimals
            fn() => -(rand(1, 9999) / 100),
            // Very small negative decimals
            fn() => -(rand(1, 99) / 10000),
            // Large negative decimals
            fn() => -(rand(10000, 9999999) / 100),
            // Negative with many decimal places
            fn() => -(rand(1, 999999) / 1000000),
            // Edge case: just below zero
            fn() => -0.01,
            // Edge case: very large negative
            fn() => -(float)rand(1000000, 9999999),
        ];

        $strategy = $strategies[array_rand($strategies)];
        return $strategy();
    }

    /**
     * Property: For any random negative value, fee store is rejected with validation error.
     *
     * @test
     */
    public function store_fee_rejects_any_negative_value(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $negativeValue = $this->randomNegativeNumber();

            $response = $this->actingAs($this->admin, 'admin')
                ->postJson(route('admin.fees.store'), [
                    'name' => 'Test Fee ' . $i,
                    'type' => ['flat', 'percentage'][rand(0, 1)],
                    'value' => $negativeValue,
                    'is_active' => true,
                ]);

            $response->assertStatus(422);
            $response->assertJsonValidationErrors('value');

            // Verify no fee was created
            $this->assertDatabaseMissing('fees', [
                'name' => 'Test Fee ' . $i,
            ]);
        }
    }

    /**
     * Property: For any random negative value, fee update is rejected with validation error.
     *
     * @test
     */
    public function update_fee_rejects_any_negative_value(): void
    {
        // Create a valid fee first
        $fee = Fee::create([
            'name' => 'Existing Fee',
            'type' => 'flat',
            'value' => 5.00,
            'is_active' => true,
        ]);

        $originalValue = $fee->value;
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $negativeValue = $this->randomNegativeNumber();

            $response = $this->actingAs($this->admin, 'admin')
                ->putJson(route('admin.fees.update', $fee), [
                    'name' => 'Existing Fee',
                    'type' => 'flat',
                    'value' => $negativeValue,
                    'is_active' => true,
                ]);

            $response->assertStatus(422);
            $response->assertJsonValidationErrors('value');

            // Verify the fee value was NOT changed
            $fee->refresh();
            $this->assertEquals(
                $originalValue,
                $fee->value,
                "Fee value changed to '{$fee->value}' after submitting negative value '{$negativeValue}'. Iteration: {$i}"
            );
        }
    }

    /**
     * Property: For any random negative min_amount, fee store is rejected.
     *
     * @test
     */
    public function store_fee_rejects_negative_min_amount(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $negativeMinAmount = $this->randomNegativeNumber();

            $response = $this->actingAs($this->admin, 'admin')
                ->postJson(route('admin.fees.store'), [
                    'name' => 'Min Amount Fee ' . $i,
                    'type' => 'flat',
                    'value' => 10.00,
                    'min_amount' => $negativeMinAmount,
                    'is_active' => true,
                ]);

            $response->assertStatus(422);
            $response->assertJsonValidationErrors('min_amount');

            // Verify no fee was created
            $this->assertDatabaseMissing('fees', [
                'name' => 'Min Amount Fee ' . $i,
            ]);
        }
    }

    /**
     * Property: For any random negative max_amount, fee store is rejected.
     *
     * @test
     */
    public function store_fee_rejects_negative_max_amount(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $negativeMaxAmount = $this->randomNegativeNumber();

            $response = $this->actingAs($this->admin, 'admin')
                ->postJson(route('admin.fees.store'), [
                    'name' => 'Max Amount Fee ' . $i,
                    'type' => 'percentage',
                    'value' => 2.50,
                    'max_amount' => $negativeMaxAmount,
                    'is_active' => true,
                ]);

            $response->assertStatus(422);
            $response->assertJsonValidationErrors('max_amount');

            // Verify no fee was created
            $this->assertDatabaseMissing('fees', [
                'name' => 'Max Amount Fee ' . $i,
            ]);
        }
    }

    /**
     * Property: Positive values are accepted (sanity check to confirm the property boundary).
     *
     * @test
     */
    public function store_fee_accepts_valid_positive_values(): void
    {
        $iterations = 20;

        for ($i = 0; $i < $iterations; $i++) {
            $positiveValue = rand(1, 100000) / 100;

            $response = $this->actingAs($this->admin, 'admin')
                ->postJson(route('admin.fees.store'), [
                    'name' => 'Valid Fee ' . $i . ' ' . uniqid(),
                    'type' => ['flat', 'percentage'][rand(0, 1)],
                    'value' => $positiveValue,
                    'is_active' => true,
                ]);

            $response->assertStatus(201);
            $response->assertJsonMissing(['errors']);
        }
    }

    /**
     * Property: Zero value is accepted as a boundary case.
     *
     * @test
     */
    public function store_fee_accepts_zero_value(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.fees.store'), [
                'name' => 'Zero Fee',
                'type' => 'flat',
                'value' => 0,
                'is_active' => true,
            ]);

        $response->assertStatus(201);
    }
}
