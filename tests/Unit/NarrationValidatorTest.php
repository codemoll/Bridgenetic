<?php

namespace Tests\Unit;

use App\DTOs\ValidationResult;
use App\Models\AuditLog;
use App\Models\NarrationBlacklist;
use App\Services\NarrationValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NarrationValidatorTest extends TestCase
{
    use RefreshDatabase;

    private NarrationValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new NarrationValidator();
    }

    // ─── Length Validation ───────────────────────────────────────────────

    public function test_rejects_narration_shorter_than_3_characters(): void
    {
        $result = $this->validator->validate('ab');

        $this->assertFalse($result->passed);
        $this->assertEquals('length', $result->failedRule);
        $this->assertEquals('format', $result->category);
    }

    public function test_rejects_empty_narration(): void
    {
        $result = $this->validator->validate('');

        $this->assertFalse($result->passed);
        $this->assertEquals('length', $result->failedRule);
    }

    public function test_rejects_narration_longer_than_50_characters(): void
    {
        $narration = str_repeat('a', 51);
        $result = $this->validator->validate($narration);

        $this->assertFalse($result->passed);
        $this->assertEquals('length', $result->failedRule);
        $this->assertEquals('format', $result->category);
    }

    public function test_accepts_narration_with_exactly_3_characters(): void
    {
        $result = $this->validator->validate('abc');

        $this->assertTrue($result->passed);
    }

    public function test_accepts_narration_with_exactly_50_characters(): void
    {
        $narration = str_repeat('a', 50);
        $result = $this->validator->validate($narration);

        $this->assertTrue($result->passed);
    }

    // ─── Character Set Validation ────────────────────────────────────────

    public function test_rejects_narration_with_special_characters(): void
    {
        $result = $this->validator->validate('Hello@World');

        $this->assertFalse($result->passed);
        $this->assertEquals('character_set', $result->failedRule);
        $this->assertEquals('format', $result->category);
    }

    public function test_rejects_narration_with_underscore(): void
    {
        $result = $this->validator->validate('hello_world');

        $this->assertFalse($result->passed);
        $this->assertEquals('character_set', $result->failedRule);
    }

    public function test_accepts_narration_with_alphanumeric_and_spaces(): void
    {
        $result = $this->validator->validate('John Doe 123');

        $this->assertTrue($result->passed);
    }

    public function test_accepts_narration_with_hyphens(): void
    {
        $result = $this->validator->validate('Mary-Jane Watson');

        $this->assertTrue($result->passed);
    }

    public function test_accepts_narration_with_apostrophes(): void
    {
        $result = $this->validator->validate("O'Brien Shop");

        $this->assertTrue($result->passed);
    }

    // ─── Blacklist Validation ────────────────────────────────────────────

    public function test_rejects_narration_containing_blacklisted_word(): void
    {
        NarrationBlacklist::create([
            'word' => 'scam',
            'category' => 'blacklist',
            'is_active' => true,
        ]);

        $result = $this->validator->validate('This is a scam account');

        $this->assertFalse($result->passed);
        $this->assertEquals('blacklist', $result->failedRule);
        $this->assertEquals('blacklist', $result->category);
    }

    public function test_blacklist_check_is_case_insensitive(): void
    {
        NarrationBlacklist::create([
            'word' => 'fraud',
            'category' => 'blacklist',
            'is_active' => true,
        ]);

        $result = $this->validator->validate('FRAUD Account');

        $this->assertFalse($result->passed);
        $this->assertEquals('blacklist', $result->failedRule);
    }

    public function test_blacklist_check_is_partial_match(): void
    {
        NarrationBlacklist::create([
            'word' => 'scam',
            'category' => 'blacklist',
            'is_active' => true,
        ]);

        $result = $this->validator->validate('Scammer Shop');

        $this->assertFalse($result->passed);
        $this->assertEquals('blacklist', $result->failedRule);
    }

    public function test_ignores_inactive_blacklist_entries(): void
    {
        NarrationBlacklist::create([
            'word' => 'test',
            'category' => 'blacklist',
            'is_active' => false,
        ]);

        $result = $this->validator->validate('Test Account');

        $this->assertTrue($result->passed);
    }

    public function test_ignores_non_blacklist_category_entries_in_blacklist_check(): void
    {
        NarrationBlacklist::create([
            'word' => 'GTBank',
            'category' => 'bank',
            'is_active' => true,
        ]);

        // The blacklist check itself won't catch this, but institution check will
        // This test verifies the blacklist check only looks at 'blacklist' category
        $result = $this->validator->validate('GTBank Account');

        $this->assertFalse($result->passed);
        // Should be caught by institution_name check, not blacklist
        $this->assertEquals('institution_name', $result->failedRule);
    }

    // ─── Institution Names Validation ────────────────────────────────────

    public function test_rejects_narration_containing_bank_name(): void
    {
        NarrationBlacklist::create([
            'word' => 'GTBank',
            'category' => 'bank',
            'is_active' => true,
        ]);

        $result = $this->validator->validate('GTBank Savings');

        $this->assertFalse($result->passed);
        $this->assertEquals('institution_name', $result->failedRule);
        $this->assertEquals('bank', $result->category);
    }

    public function test_rejects_narration_containing_institution_name(): void
    {
        NarrationBlacklist::create([
            'word' => 'CBN',
            'category' => 'institution',
            'is_active' => true,
        ]);

        $result = $this->validator->validate('CBN Account');

        $this->assertFalse($result->passed);
        $this->assertEquals('institution_name', $result->failedRule);
        $this->assertEquals('institution', $result->category);
    }

    public function test_rejects_narration_containing_government_agency(): void
    {
        NarrationBlacklist::create([
            'word' => 'EFCC',
            'category' => 'government',
            'is_active' => true,
        ]);

        $result = $this->validator->validate('EFCC Office');

        $this->assertFalse($result->passed);
        $this->assertEquals('institution_name', $result->failedRule);
        $this->assertEquals('government', $result->category);
    }

    public function test_institution_check_is_case_insensitive(): void
    {
        NarrationBlacklist::create([
            'word' => 'Access Bank',
            'category' => 'bank',
            'is_active' => true,
        ]);

        $result = $this->validator->validate('access bank savings');

        $this->assertFalse($result->passed);
        $this->assertEquals('institution_name', $result->failedRule);
        $this->assertEquals('bank', $result->category);
    }

    // ─── Fraud Patterns Validation ───────────────────────────────────────

    public function test_rejects_all_numeric_narration(): void
    {
        $result = $this->validator->validate('1234567890');

        $this->assertFalse($result->passed);
        $this->assertEquals('fraud_pattern', $result->failedRule);
        $this->assertEquals('fraud', $result->category);
    }

    public function test_rejects_personal_name_with_institutional_keyword(): void
    {
        $result = $this->validator->validate('John bank');

        $this->assertFalse($result->passed);
        $this->assertEquals('fraud_pattern', $result->failedRule);
        $this->assertEquals('fraud', $result->category);
    }

    public function test_rejects_narration_matching_fraud_pattern_from_db(): void
    {
        NarrationBlacklist::create([
            'word' => 'money doubling',
            'category' => 'fraud_pattern',
            'is_active' => true,
        ]);

        $result = $this->validator->validate('money doubling scheme');

        $this->assertFalse($result->passed);
        $this->assertEquals('fraud_pattern', $result->failedRule);
        $this->assertEquals('fraud', $result->category);
    }

    public function test_accepts_narration_with_numbers_mixed_with_letters(): void
    {
        $result = $this->validator->validate('Shop 123 Main');

        $this->assertTrue($result->passed);
    }

    // ─── Valid Narrations ────────────────────────────────────────────────

    public function test_accepts_valid_simple_narration(): void
    {
        $result = $this->validator->validate('My Shop');

        $this->assertTrue($result->passed);
        $this->assertNull($result->failedRule);
        $this->assertNull($result->category);
        $this->assertNull($result->message);
    }

    public function test_accepts_valid_narration_with_all_allowed_chars(): void
    {
        $result = $this->validator->validate("O'Brien's E-Shop 2024");

        $this->assertTrue($result->passed);
    }

    // ─── Audit Logging ───────────────────────────────────────────────────

    public function test_logs_rejected_narration_to_audit_trail(): void
    {
        $this->validator->validate('ab', 42);

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => 'narration_validation',
            'auditable_id' => 42,
            'user_type' => 'merchant',
            'user_id' => 42,
            'action' => 'narration_rejected',
        ]);
    }

    public function test_does_not_log_when_narration_passes(): void
    {
        $this->validator->validate('Valid Narration', 42);

        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'narration_rejected',
        ]);
    }

    public function test_audit_log_contains_narration_and_matched_rule(): void
    {
        $this->validator->validate('ab', 10);

        $log = AuditLog::where('action', 'narration_rejected')->first();

        $this->assertNotNull($log);
        $this->assertEquals('ab', $log->new_values['narration']);
        $this->assertEquals('length', $log->new_values['matched_rule']);
        $this->assertArrayHasKey('timestamp', $log->new_values);
    }
}
