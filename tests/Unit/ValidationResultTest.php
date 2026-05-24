<?php

namespace Tests\Unit;

use App\DTOs\ValidationResult;
use Tests\TestCase;

class ValidationResultTest extends TestCase
{
    public function test_pass_creates_passing_result(): void
    {
        $result = ValidationResult::pass();

        $this->assertTrue($result->passed);
        $this->assertNull($result->failedRule);
        $this->assertNull($result->category);
        $this->assertNull($result->message);
    }

    public function test_fail_creates_failing_result_with_details(): void
    {
        $result = ValidationResult::fail(
            'blacklist',
            'bank',
            'Narration contains a prohibited bank name'
        );

        $this->assertFalse($result->passed);
        $this->assertEquals('blacklist', $result->failedRule);
        $this->assertEquals('bank', $result->category);
        $this->assertEquals('Narration contains a prohibited bank name', $result->message);
    }

    public function test_fail_preserves_different_categories(): void
    {
        $categories = [
            ['length', 'validation', 'Narration must be between 3 and 50 characters'],
            ['character_set', 'validation', 'Narration contains invalid characters'],
            ['institution_name', 'institution', 'Narration contains an institution name'],
            ['fraud_pattern', 'fraud', 'Narration matches a fraud pattern'],
        ];

        foreach ($categories as [$rule, $category, $message]) {
            $result = ValidationResult::fail($rule, $category, $message);

            $this->assertFalse($result->passed);
            $this->assertEquals($rule, $result->failedRule);
            $this->assertEquals($category, $result->category);
            $this->assertEquals($message, $result->message);
        }
    }

    public function test_properties_are_readonly(): void
    {
        $result = ValidationResult::pass();

        $reflection = new \ReflectionClass($result);
        $properties = $reflection->getProperties();

        foreach ($properties as $property) {
            $this->assertTrue($property->isReadOnly(), "Property {$property->getName()} should be readonly");
        }
    }
}
