<?php

namespace App\DTOs;

class ValidationResult
{
    public function __construct(
        public readonly bool $passed,
        public readonly ?string $failedRule = null,
        public readonly ?string $category = null,
        public readonly ?string $message = null,
    ) {}

    /**
     * Create a passing validation result.
     */
    public static function pass(): self
    {
        return new self(passed: true);
    }

    /**
     * Create a failing validation result.
     */
    public static function fail(string $rule, string $category, string $message): self
    {
        return new self(
            passed: false,
            failedRule: $rule,
            category: $category,
            message: $message,
        );
    }
}
