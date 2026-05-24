<?php

namespace Database\Factories;

use App\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Merchant>
 */
class MerchantFactory extends Factory
{
    protected $model = Merchant::class;

    /**
     * Valid enum values for merchant status.
     * Must match: enum('status', ['active', 'inactive', 'suspended', 'frozen'])
     */
    private const VALID_STATUSES = ['active', 'inactive', 'suspended', 'frozen'];

    /**
     * Valid enum values for merchant kyc_status.
     * Must match: enum('kyc_status', ['pending', 'submitted', 'approved', 'rejected'])
     */
    private const VALID_KYC_STATUSES = ['pending', 'submitted', 'approved', 'rejected'];

    public function definition(): array
    {
        return [
            'business_name' => fake()->company(),
            'business_email' => fake()->unique()->safeEmail(),
            'phone' => '080' . fake()->numerify('########'),
            'password' => 'password123',
            'status' => fake()->randomElement(self::VALID_STATUSES),
            'kyc_status' => fake()->randomElement(self::VALID_KYC_STATUSES),
            'available_balance' => fake()->randomFloat(2, 0, 100000),
            'pending_balance' => fake()->randomFloat(2, 0, 10000),
            'withdrawn_balance' => fake()->randomFloat(2, 0, 50000),
            'business_type' => fake()->randomElement(['individual', 'registered_business']),
            'business_category' => fake()->randomElement(['Retail', 'Technology', 'Finance', 'Healthcare']),
            'business_address' => fake()->address(),
            'city' => fake()->city(),
            'state' => fake()->state(),
            'country' => 'Nigeria',
        ];
    }

    /**
     * State: active merchant with approved KYC.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
            'kyc_status' => 'approved',
            'email_verified_at' => now(),
        ]);
    }

    /**
     * State: inactive merchant with pending KYC.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
            'kyc_status' => 'pending',
        ]);
    }

    /**
     * State: suspended merchant.
     */
    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'suspended',
        ]);
    }

    /**
     * State: frozen merchant.
     */
    public function frozen(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'frozen',
        ]);
    }

    /**
     * State: merchant with verified email.
     */
    public function emailVerified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => now(),
        ]);
    }

    /**
     * State: merchant with unverified email.
     */
    public function emailUnverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
